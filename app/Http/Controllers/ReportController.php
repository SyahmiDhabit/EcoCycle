<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\MarketplaceReview;
use App\Models\MaterialExchange;
use App\Models\User;
use App\Models\WasteRecord;
use App\Services\MalaysiaTimeFormatter;
use App\Services\ReportPayments;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        /** @var User $business */
        $business = Auth::user();
        if ($business->account_status !== 'approved') {
            return redirect()->route('business.dashboard');
        }

        $validator = Validator::make($request->query(), [
            'period' => ['nullable', 'in:day,week,month,quarter,year,custom'],
            'from' => ['exclude_unless:period,custom', 'required', 'date_format:Y-m-d', 'after_or_equal:1900-01-01'],
            'to' => ['exclude_unless:period,custom', 'required', 'date_format:Y-m-d', 'after_or_equal:from', 'before_or_equal:9998-12-31'],
            'role' => ['nullable', 'in:all,sales,purchases'],
        ]);
        $validator->after(function ($validator) use ($request): void {
            if ($request->query('period') === 'custom' && $validator->errors()->isEmpty()
                && CarbonImmutable::parse($request->query('from'), MalaysiaTimeFormatter::TIMEZONE)
                    ->diffInDays(CarbonImmutable::parse($request->query('to'), MalaysiaTimeFormatter::TIMEZONE)) > 3660) {
                $validator->errors()->add('to', 'Choose a date range of at most 10 years.');
            }
        });
        $filters = $validator->fails() ? [] : $validator->validated();
        $period = $filters['period'] ?? 'week';
        $role = $filters['role'] ?? 'all';
        $today = CarbonImmutable::today(MalaysiaTimeFormatter::TIMEZONE);
        [$start, $end] = match ($period) {
            'day' => [$today, $today],
            'month' => [$today->startOfMonth(), $today],
            'quarter' => [$today->subMonthsNoOverflow(3), $today],
            'year' => [$today->startOfYear(), $today],
            'custom' => [
                CarbonImmutable::parse($filters['from'], MalaysiaTimeFormatter::TIMEZONE),
                CarbonImmutable::parse($filters['to'], MalaysiaTimeFormatter::TIMEZONE),
            ],
            default => [$today->startOfWeek(), $today],
        };
        $until = $end->addDay();
        $inPeriod = static fn ($date): bool => $date !== null && $date >= $start && $date < $until;
        $items = Item::where('business_id', $business->id)->get(['id', 'category', 'reusability', 'quantity', 'status', 'created_at']);
        $cohort = $items->filter(fn (Item $item): bool => $inPeriod($item->created_at));
        $listedCohort = $cohort->filter(fn (Item $item): bool => in_array($item->status, ['active', 'inactive', 'sold', 'completed'], true));
        $orders = MaterialExchange::query()->where(fn (Builder $query): Builder => $query
            ->where('provider_business_id', $business->id)->orWhere('requester_business_id', $business->id));
        $periodOrders = (clone $orders)->where('created_at', '>=', $start)->where('created_at', '<', $until);
        $paidOrders = ReportPayments::inPeriod(clone $orders, $start, $end)->get();
        $paidSales = $paidOrders->where('provider_business_id', $business->id);
        $paidPurchases = $paidOrders->where('requester_business_id', $business->id);
        $days = $start->diffInDays($end);
        [$trendInterval, $trendFormat] = match (true) {
            $period === 'day' => ['hour', 'h:i:s A'],
            $days <= 45 => ['day', 'd/m/Y'],
            $days <= 120 => ['week', 'd/m/Y'],
            $days <= 730 => ['month', 'M Y'],
            default => ['year', 'Y'],
        };
        $buckets = [];
        for ($date = $start->startOf($trendInterval); $date < $until; $date = $date->addUnit($trendInterval, 1)) {
            $buckets[$date->format($trendFormat)] = 0;
        }
        $financialTrends = [];
        $paidSalesByCurrency = [];
        $paidPurchasesByCurrency = [];
        foreach ($paidOrders as $order) {
            $payment = $order->payment;
            $currency = strtoupper(trim((string) $payment->currency));
            $amount = ReportPayments::minorUnits((string) $payment->amount);
            $label = CarbonImmutable::instance($payment->paid_at)->startOf($trendInterval)->format($trendFormat);
            $financialTrends[$currency] ??= ['sales' => $buckets, 'purchases' => $buckets];
            if ((int) $order->provider_business_id === (int) $business->id) {
                $paidSalesByCurrency[$currency] = ($paidSalesByCurrency[$currency] ?? 0) + $amount;
                $financialTrends[$currency]['sales'][$label] += $amount;
            }
            if ((int) $order->requester_business_id === (int) $business->id) {
                $paidPurchasesByCurrency[$currency] = ($paidPurchasesByCurrency[$currency] ?? 0) + $amount;
                $financialTrends[$currency]['purchases'][$label] += $amount;
            }
        }
        ksort($paidSalesByCurrency);
        ksort($paidPurchasesByCurrency);
        ksort($financialTrends);
        $asMajorUnits = static fn (array $values): array => array_map(static fn (int $amount): float => $amount / 100, $values);
        $ledger = (clone $orders)->where(fn (Builder $query): Builder => $query
            ->where(fn (Builder $created): Builder => $created->where('created_at', '>=', $start)->where('created_at', '<', $until))
            ->orWhere(fn (Builder $paid): Builder => ReportPayments::inPeriod($paid, $start, $end)));
        if ($role === 'sales') {
            $ledger->where('provider_business_id', $business->id);
        } elseif ($role === 'purchases') {
            $ledger->where('requester_business_id', $business->id);
        }
        $recentTransactions = $ledger->with(['listing', 'provider', 'requester', 'payment'])->latest()->orderByDesc('id')->get();
        $wasteRecords = WasteRecord::where('business_id', $business->id)->where('recorded_at', '>=', $start->toDateString())
            ->where('recorded_at', '<', $until->toDateString())->latest('recorded_at')->orderByDesc('id')->get();
        $facilityPayments = $wasteRecords->sum(fn (WasteRecord $record): int => ReportPayments::minorUnits((string) ($record->facility_payment_rm ?? '0')));

        return view('business.reports.index', [
            'business' => $business, 'period' => $period, 'role' => $role, 'start' => $start, 'end' => $end,
            'filterErrors' => $validator->errors(), 'totalItems' => $cohort->count(), 'totalTransactions' => $periodOrders->count(),
            'totalSalesRevenue' => ($paidSalesByCurrency['MYR'] ?? 0) / 100,
            'totalPurchasesSpent' => ($paidPurchasesByCurrency['MYR'] ?? 0) / 100,
            'paidSalesByCurrency' => $paidSalesByCurrency, 'paidPurchasesByCurrency' => $paidPurchasesByCurrency,
            'financialTrends' => $financialTrends,
            'salesTrend' => $asMajorUnits($financialTrends['MYR']['sales'] ?? $buckets),
            'purchaseTrend' => $asMajorUnits($financialTrends['MYR']['purchases'] ?? $buckets),
            'trendInterval' => $trendInterval, 'totalSalesOrders' => $paidSales->count(), 'totalPurchasesOrders' => $paidPurchases->count(),
            'totalFacilityPayments' => $facilityPayments / 100,
            'listingCategories' => $listedCohort->countBy(fn (Item $item): string => trim((string) $item->category) ?: 'Uncategorised')->sortDesc()->all(),
            'reusability' => ['Reusable' => $cohort->where('reusability', 'reusable')->count(), 'Non-reusable' => $cohort->where('reusability', 'not_reusable')->count()],
            'receivedRatings' => MarketplaceReview::where('seller_business_id', $business->id)->where('created_at', '>=', $start)
                ->where('created_at', '<', $until)->pluck('rating')->countBy(),
            'wasteStatuses' => $wasteRecords->countBy(fn (WasteRecord $record): string => $record->status
                ? ucfirst(str_replace('_', ' ', $record->status)) : 'Unspecified')->sortDesc()->all(),
            'recentTransactions' => $recentTransactions, 'recentWasteLogs' => $wasteRecords->take(8),
        ]);
    }
}
