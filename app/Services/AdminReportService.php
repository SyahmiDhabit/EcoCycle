<?php

namespace App\Services;

use App\Models\Item;
use App\Models\MaterialExchange;
use App\Models\Payment;
use App\Models\User;
use App\Models\WasteRecord;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

class AdminReportService
{
    /**
     * Same calendar periods as Business Reports; the end date is inclusive.
     *
     * @param  array<string, mixed>  $filters
     * @return array{CarbonImmutable, CarbonImmutable}
     */
    public function dateRange(array $filters): array
    {
        $today = CarbonImmutable::today(MalaysiaTimeFormatter::TIMEZONE);

        return match ($filters['period']) {
            'day' => [$today, $today],
            'week' => [$today->startOfWeek(), $today],
            'quarter' => [$today->subMonthsNoOverflow(3), $today],
            'year' => [$today->startOfYear(), $today],
            'custom' => [
                CarbonImmutable::parse($filters['from'], MalaysiaTimeFormatter::TIMEZONE),
                CarbonImmutable::parse($filters['to'], MalaysiaTimeFormatter::TIMEZONE),
            ],
            default => [$today->startOfMonth(), $today],
        };
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function build(array $filters, CarbonImmutable $start, CarbonImmutable $end): array
    {
        $until = $end->addDay();
        $businessId = empty($filters['business_id']) ? null : (int) $filters['business_id'];
        $businesses = User::query()->when($businessId, fn (Builder $query): Builder => $query->whereKey($businessId))
            ->where('created_at', '>=', $start)->where('created_at', '<', $until);
        $items = Item::query()->when($businessId, fn (Builder $query): Builder => $query->where('business_id', $businessId))
            ->where('created_at', '>=', $start)->where('created_at', '<', $until);
        $waste = WasteRecord::query()->when($businessId, fn (Builder $query): Builder => $query->where('business_id', $businessId))
            ->where('recorded_at', '>=', $start->toDateString())->where('recorded_at', '<', $until->toDateString());

        $orders = $this->scopeOrders(MaterialExchange::query(), $filters);
        $periodOrders = (clone $orders)->where('created_at', '>=', $start)->where('created_at', '<', $until);

        $validPayment = fn (Builder $query): Builder => $this->usablePayment($query)
            ->where('paid_at', '>=', $start)->where('paid_at', '<', $until);
        $eligibleOrders = $this->eligiblePaidOrders(clone $orders);
        $paidOrders = (clone $eligibleOrders)->whereHas('payment', $validPayment)->with('payment');

        $days = $start->diffInDays($end);
        [$interval, $format] = match (true) {
            $filters['period'] === 'day' => ['hour', 'h:i:s A'],
            $days <= 45 => ['day', 'd/m/Y'],
            $days <= 120 => ['week', 'd/m/Y'],
            $days <= 730 => ['month', 'M Y'],
            default => ['year', 'Y'],
        };
        $orderTrend = [];
        for ($date = $start->startOf($interval); $date < $until; $date = $date->addUnit($interval, 1)) {
            $orderTrend[$date->format($format)] = 0;
        }
        $paidTrend = $orderTrend;
        foreach ((clone $periodOrders)->select(['id', 'created_at'])->lazyById(250) as $order) {
            $label = CarbonImmutable::instance($order->created_at)->startOf($interval)->format($format);
            $orderTrend[$label]++;
        }

        $paidByCurrency = [];
        $paidCount = 0;
        foreach ($paidOrders->select('material_exchange.id')->lazyById(250) as $order) {
            /** @var Payment $payment */
            $payment = $order->payment;
            $currency = strtoupper(trim((string) $payment->currency));
            $paidByCurrency[$currency] = ($paidByCurrency[$currency] ?? 0) + $this->hundredths((string) $payment->amount);
            $label = CarbonImmutable::instance($payment->paid_at)->startOf($interval)->format($format);
            $paidTrend[$label]++;
            $paidCount++;
        }
        ksort($paidByCurrency);

        $missingPaymentCount = (clone $eligibleOrders)
            ->where(function (Builder $query) use ($start, $until): void {
                $query->where(fn (Builder $query): Builder => $query->where('paid_at', '>=', $start)->where('paid_at', '<', $until))
                    ->orWhere(fn (Builder $query): Builder => $query->whereNull('paid_at')->where('created_at', '>=', $start)->where('created_at', '<', $until));
            })
            ->whereDoesntHave('payment', fn (Builder $query): Builder => $this->usablePayment($query))
            ->count();

        $wasteByUnit = [];
        $wasteStatuses = [];
        foreach ((clone $waste)->select(['id', 'quantity', 'unit', 'status'])->lazyById(250) as $record) {
            $unit = trim((string) $record->unit) ?: 'Unspecified';
            $wasteByUnit[$unit] ??= ['quantity' => 0, 'finalized' => 0, 'records' => 0];
            $quantity = $this->hundredths((string) $record->quantity);
            $wasteByUnit[$unit]['quantity'] += $quantity;
            $wasteByUnit[$unit]['records']++;
            if ($record->isFinalized()) {
                $wasteByUnit[$unit]['finalized'] += $quantity;
            }
            $status = WasteRecord::statusLabel((string) $record->status);
            $wasteStatuses[$status] = ($wasteStatuses[$status] ?? 0) + 1;
        }
        ksort($wasteByUnit);
        arsort($wasteStatuses);

        $orderStatuses = [];
        $statusExpression = $this->orderStatusExpression();
        foreach ((clone $periodOrders)->selectRaw($statusExpression.' AS report_status, COUNT(*) AS aggregate')->groupByRaw($statusExpression)->get() as $row) {
            $status = MaterialExchange::formatDeliveryStatus($row->report_status);
            $orderStatuses[$status] = ($orderStatuses[$status] ?? 0) + (int) $row->aggregate;
        }
        $categories = [];
        foreach ((clone $items)->select('category')->selectRaw('COUNT(*) AS aggregate')->groupBy('category')->get() as $row) {
            $category = trim((string) $row->category) ?: 'Uncategorised';
            $categories[$category] = ($categories[$category] ?? 0) + (int) $row->aggregate;
        }
        arsort($categories);

        return [
            'metrics' => [
                'businesses' => (clone $businesses)->count(),
                'orders' => (clone $periodOrders)->count(),
                'paidTransactions' => $paidCount,
                'items' => (clone $items)->count(),
                'paidByCurrency' => $paidByCurrency,
                'missingPayments' => $missingPaymentCount,
            ],
            'businessStatuses' => (clone $businesses)->select('account_status')->selectRaw('COUNT(*) AS aggregate')
                ->groupBy('account_status')->pluck('aggregate', 'account_status')->all(),
            'charts' => [
                'trend' => ['labels' => array_keys($orderTrend), 'orders' => array_values($orderTrend), 'paid' => array_values($paidTrend)],
                'statuses' => $orderStatuses,
                'categories' => $categories,
                'waste' => $wasteStatuses,
            ],
            'wasteByUnit' => $wasteByUnit,
            'mostTradedMaterials' => $this->mostTradedMaterials(clone $periodOrders),
            'orders' => $this->ordersForExport($filters, $start, $end)
                ->paginate(15, ['*'], 'page', (int) ($filters['page'] ?? 1))->appends(collect($filters)->except('page')->all()),
            'trendInterval' => $interval,
        ];
    }

    /**
     * The screen and export share the same filters, relationships and ordering.
     *
     * @param  array<string, mixed>  $filters
     * @return Builder<MaterialExchange>
     */
    public function ordersForExport(array $filters, CarbonImmutable $start, CarbonImmutable $end): Builder
    {
        return $this->scopeOrders(MaterialExchange::query(), $filters)
            ->where('created_at', '>=', $start)->where('created_at', '<', $end->addDay())
            ->with(['provider:id,business_name,name', 'requester:id,business_name,name', 'item:id,name', 'payment', 'invoice'])
            ->latest()->orderByDesc('id');
    }

    /**
     * @param  Builder<MaterialExchange>  $query
     * @param  array<string, mixed>  $filters
     * @return Builder<MaterialExchange>
     */
    private function scopeOrders(Builder $query, array $filters): Builder
    {
        if (! empty($filters['business_id'])) {
            $businessId = (int) $filters['business_id'];
            $query->where(fn (Builder $query): Builder => $query->where('provider_business_id', $businessId)->orWhere('requester_business_id', $businessId));
        }
        if (! empty($filters['order_status'])) {
            $query->whereRaw('('.$this->orderStatusExpression().') = ?', [$filters['order_status']]);
        }
        if (! empty($filters['payment_status'])) {
            $query->whereRaw('('.$this->paymentStatusExpression().') = ?', [$filters['payment_status']]);
        }

        return $query;
    }

    /** @param Builder<Payment> $query */
    /**
     * @return array{amount: int, orders: int, months: array<string, array{amount: int, orders: int}>}
     */
    public function marketplaceSummary(): array
    {
        $now = CarbonImmutable::now(MalaysiaTimeFormatter::TIMEZONE);
        $months = [];
        for ($month = $now->startOfMonth()->subMonths(5); $month <= $now; $month = $month->addMonth()) {
            $months[$month->format('M Y')] = ['amount' => 0, 'orders' => 0];
        }

        $totalAmount = 0;
        $totalOrders = 0;
        $orders = $this->eligiblePaidOrders(MaterialExchange::query())
            ->whereHas('payment', fn (Builder $query): Builder => $this->usablePayment($query)->where('paid_at', '<=', $now))
            ->with('payment');

        foreach ($orders->select('material_exchange.id')->lazyById(250) as $order) {
            $payment = $order->payment;
            $amount = strtoupper(trim((string) $payment->currency)) === 'MYR' ? $this->hundredths((string) $payment->amount) : 0;
            $totalAmount += $amount;
            $totalOrders++;

            $label = $payment->paid_at->format('M Y');
            if (isset($months[$label])) {
                $months[$label]['amount'] += $amount;
                $months[$label]['orders']++;
            }
        }

        return ['amount' => $totalAmount, 'orders' => $totalOrders, 'months' => $months];
    }

    private function eligiblePaidOrders(Builder $query): Builder
    {
        return ReportPayments::eligible($query);
    }

    private function usablePayment(Builder $query): Builder
    {
        return ReportPayments::usable($query);
    }

    /** @return list<array{material: string, item_id: ?int, unit: string, transactions: int, quantity: int}> */
    private function mostTradedMaterials(Builder $orders): array
    {
        $orders->where('quantity', '>', 0)
            ->where(fn (Builder $query): Builder => $query->whereNull('status')->orWhereNotIn('status', ['cancelled', 'declined']))
            ->where(fn (Builder $query): Builder => $query->whereNull('payment_status')->orWhereNotIn('payment_status', ['failed', 'refunded', 'cancelled']))
            ->where(fn (Builder $query): Builder => $query->whereIn('delivery_status', ['delivered', 'completed', 'returned'])
                ->orWhere(fn (Builder $legacy): Builder => $legacy->where('status', 'completed')->where(fn (Builder $status): Builder => $status->whereNull('delivery_status')->orWhere('delivery_status', ''))))
            ->where(fn (Builder $query): Builder => $query->whereIn('listing_type', ['free', 'lend'])
                ->orWhere(fn (Builder $purchase): Builder => ReportPayments::eligible($purchase)->whereHas('payment', fn (Builder $payment): Builder => ReportPayments::usable($payment))));
        $materials = [];
        foreach ($orders->with('item:id,name')->lazyById(250) as $order) {
            $unit = trim((string) $order->unit) ?: 'Unspecified';
            $name = trim((string) ($order->item_name ?: $order->item?->name)) ?: 'Unavailable material';
            $key = json_encode([$order->item_id ?? $name, $unit], JSON_THROW_ON_ERROR);
            $materials[$key] ??= ['material' => $name, 'item_id' => $order->item_id, 'unit' => $unit, 'transactions' => 0, 'quantity' => 0];
            $materials[$key]['transactions']++;
            $materials[$key]['quantity'] += ReportPayments::minorUnits((string) $order->quantity);
        }
        $materials = array_values($materials);
        usort($materials, static fn (array $a, array $b): int => ($b['transactions'] <=> $a['transactions'])
            ?: strcasecmp($a['material'], $b['material']) ?: strcmp($a['unit'], $b['unit']) ?: (($a['item_id'] ?? 0) <=> ($b['item_id'] ?? 0)));

        return array_slice($materials, 0, 10);
    }

    /** The same display rules as MaterialExchange::normalizedPaymentStatus(). */
    private function paymentStatusExpression(): string
    {
        return "CASE WHEN listing_type IN ('free', 'lend') OR total_price <= 0 OR payment_status = 'free' THEN 'free' "
            ."WHEN payment_status IN ('paid', 'failed', 'cancelled', 'refunded') THEN payment_status ELSE 'pending' END";
    }

    /** Keep chart groups and filters consistent with deliveryStatusLabel(). */
    private function orderStatusExpression(): string
    {
        $knownStatuses = "'".implode("', '", array_keys(MaterialExchange::DELIVERY_STATUS_LABELS))."'";

        return "CASE WHEN delivery_status IS NULL OR delivery_status = '' THEN CASE WHEN (".$this->paymentStatusExpression().") = 'pending' "
            ."THEN 'payment_pending' ELSE 'confirmed' END WHEN delivery_status IN (".$knownStatuses.") THEN delivery_status ELSE 'payment_pending' END";
    }

    private function hundredths(string $decimal): int
    {
        return ReportPayments::minorUnits($decimal);
    }
}
