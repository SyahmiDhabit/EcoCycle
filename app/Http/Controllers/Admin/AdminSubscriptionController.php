<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminNotification;
use App\Models\BusinessSubscription;
use App\Models\Payment;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPlan;
use App\Services\InvoicePdfGenerator;
use App\Services\MalaysiaTimeFormatter;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminSubscriptionController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'business' => ['nullable', 'string', 'max:120'],
            'plan' => ['nullable', Rule::in(['free', 'plus', 'premium'])],
            'status' => ['nullable', Rule::in(['pending', 'paid', 'failed', 'expired'])],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        $payments = SubscriptionPayment::query()->with(['business', 'plan']);
        if (! empty($filters['business'])) {
            $search = trim($filters['business']);
            $payments->whereHas('business', fn ($query) => $query->whereRaw('LOWER(business_name) LIKE ?', ['%'.mb_strtolower($search).'%']));
        }
        if (! empty($filters['plan'])) {
            $payments->where('plan_code', $filters['plan']);
        }
        if (! empty($filters['status'])) {
            $payments->where('status', $filters['status']);
        }
        if (! empty($filters['from'])) {
            $payments->where('paid_at', '>=', CarbonImmutable::parse($filters['from'], MalaysiaTimeFormatter::TIMEZONE)->startOfDay());
        }
        if (! empty($filters['to'])) {
            $payments->where('paid_at', '<', CarbonImmutable::parse($filters['to'], MalaysiaTimeFormatter::TIMEZONE)->addDay()->startOfDay());
        }

        $monthStart = CarbonImmutable::now(MalaysiaTimeFormatter::TIMEZONE)->startOfMonth();
        $fees = Payment::query()->where('status', 'paid')
            ->selectRaw('SUM(platform_fee_amount) AS total');
        $months = [];
        foreach (range(5, 0) as $offset) {
            $start = $monthStart->subMonths($offset);
            $months["month_{$offset}"] = $start->format('M Y');
            $fees->selectRaw(
                "SUM(CASE WHEN paid_at >= ? AND paid_at < ? THEN platform_fee_amount ELSE 0 END) AS month_{$offset}",
                [$start, $start->addMonth()]
            )->selectRaw(
                "COUNT(CASE WHEN paid_at >= ? AND paid_at < ? AND platform_fee_amount > 0 THEN 1 END) AS charged_month_{$offset}",
                [$start, $start->addMonth()]
            );
        }
        $totals = $fees->first();
        $feeTrend = [];
        $chargedPurchases = [];
        foreach ($months as $column => $label) {
            $feeTrend[$label] = (float) $totals->{$column};
            $chargedPurchases[$label] = (int) $totals->{"charged_{$column}"};
        }
        $paid = SubscriptionPayment::query()->where('status', 'paid');
        $marketplace = Payment::query()->where('status', 'paid');
        $feePlans = SubscriptionPlan::query()->orderBy('monthly_price')->get();
        $rateSummary = [];
        foreach ($feePlans as $plan) {
            $rateSummary[$plan->transaction_fee_rate] = ['count' => 0, 'fees' => 0.0];
        }
        $groups = (clone $marketplace)
            ->selectRaw('platform_fee_rate, COUNT(*) AS purchases, SUM(platform_fee_amount) AS fees')
            ->groupBy('platform_fee_rate')->get();
        foreach ($groups as $group) {
            $rateSummary[$group->platform_fee_rate ?? 'Unknown'] = [
                'count' => (int) $group->purchases,
                'fees' => (float) $group->fees,
            ];
        }
        krsort($rateSummary, SORT_NUMERIC);
        $now = now();

        return view('admin.subscriptions.index', [
            'filters' => $filters,
            'payments' => $payments->latest()->paginate(20)->withQueryString(),
            'totalRevenue' => (float) (clone $paid)->sum('amount'),
            'platformFeeRevenue' => (float) $totals->total,
            'feeTrend' => $feeTrend,
            'chargedPurchases' => $chargedPurchases,
            'rateSummary' => $rateSummary,
            'buyerPayments' => $marketplace->where('platform_fee_amount', '>', 0)
                ->with(['buyer', 'seller', 'invoice'])->latest('paid_at')->orderByDesc('id')
                ->paginate(15, ['*'], 'buyers_page')->withQueryString()->fragment('buyer-fees'),
            'activePaid' => BusinessSubscription::query()->where('plan_code', '!=', 'free')->where('expires_at', '>', $now)->count(),
            'planCounts' => [
                'free' => BusinessSubscription::query()->where(function ($query) use ($now): void {
                    $query->where('plan_code', 'free')->orWhere('expires_at', '<=', $now);
                })->count(),
                'plus' => BusinessSubscription::query()->where('plan_code', 'plus')->where('expires_at', '>', $now)->count(),
                'premium' => BusinessSubscription::query()->where('plan_code', 'premium')->where('expires_at', '>', $now)->count(),
            ],
            'subscriptions' => BusinessSubscription::query()->with(['business', 'plan'])->latest()->paginate(15, ['*'], 'subscriptions_page')->withQueryString(),
            'now' => $now,
            'notifications' => AdminNotification::query()->latest()->take(10)->get(),
            'unreadNotificationsCount' => AdminNotification::query()->where('is_read', false)->count(),
        ]);
    }

    public function marketplaceReceipt(Payment $payment, InvoicePdfGenerator $pdfGenerator): Response
    {
        abort_unless($payment->status === 'paid' && $payment->platform_fee_amount > 0, 404);
        $invoice = $payment->invoice()->firstOrFail();
        $filename = preg_replace('/[^A-Za-z0-9_-]/', '', $invoice->invoice_number);

        return response($pdfGenerator->generate($invoice), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'.pdf"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function receipt(SubscriptionPayment $payment, InvoicePdfGenerator $pdfGenerator, Request $request): Response
    {
        abort_unless($payment->status === 'paid', 404);
        $disposition = $request->query('download') === '1' ? 'attachment' : 'inline';

        return response($pdfGenerator->generateSubscription($payment), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => $disposition.'; filename="'.$payment->receiptNumber().'.pdf"',
        ]);
    }

    public function updateRates(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'confirmed' => ['accepted'],
            'rates' => ['required', 'array:free,plus,premium'],
            'rates.*' => ['required', 'numeric', 'between:0,100', 'decimal:0,2'],
        ]);

        DB::transaction(function () use ($validated): void {
            foreach ($validated['rates'] as $code => $rate) {
                SubscriptionPlan::query()->findOrFail($code)->update(['transaction_fee_rate' => $rate]);
            }
        });

        return back()->with('status', 'Transaction fees updated for new checkout sessions.');
    }

    public function updateFee(Request $request, SubscriptionPlan $plan): RedirectResponse
    {
        $validated = $request->validate([
            'transaction_fee_rate' => ['required', 'numeric', 'between:0,100', 'decimal:0,2'],
        ]);

        $plan->update(['transaction_fee_rate' => $validated['transaction_fee_rate']]);

        return back()->with('status', "{$plan->name} transaction fee updated. New checkout sessions will use this rate.");
    }
}
