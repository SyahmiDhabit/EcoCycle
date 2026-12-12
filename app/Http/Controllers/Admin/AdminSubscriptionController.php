<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminNotification;
use App\Models\BusinessSubscription;
use App\Models\Payment;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPlan;
use App\Services\InvoicePdfGenerator;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\RedirectResponse;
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
            $payments->where('paid_at', '>=', CarbonImmutable::parse($filters['from'], 'Asia/Kuala_Lumpur')->startOfDay()->utc());
        }
        if (! empty($filters['to'])) {
            $payments->where('paid_at', '<', CarbonImmutable::parse($filters['to'], 'Asia/Kuala_Lumpur')->addDay()->startOfDay()->utc());
        }

        $monthStart = CarbonImmutable::now('Asia/Kuala_Lumpur')->startOfMonth()->utc();
        $monthEnd = CarbonImmutable::now('Asia/Kuala_Lumpur')->startOfMonth()->addMonth()->utc();
        $paid = SubscriptionPayment::query()->where('status', 'paid');
        $now = now('UTC');

        return view('admin.subscriptions.index', [
            'filters' => $filters,
            'payments' => $payments->latest()->paginate(20)->withQueryString(),
            'totalRevenue' => (float) (clone $paid)->sum('amount'),
            'monthlyRevenue' => (float) (clone $paid)->where('paid_at', '>=', $monthStart)->where('paid_at', '<', $monthEnd)->sum('amount'),
            'platformFeeRevenue' => (float) Payment::query()->where('status', 'paid')->sum('platform_fee_amount'),
            'monthlyPlatformFeeRevenue' => (float) Payment::query()->where('status', 'paid')->where('paid_at', '>=', $monthStart)->where('paid_at', '<', $monthEnd)->sum('platform_fee_amount'),
            'feePlans' => SubscriptionPlan::query()->orderBy('monthly_price')->get(),
            'activePaid' => BusinessSubscription::query()->where('plan_code', '!=', 'free')->where('expires_at', '>', $now)->count(),
            'expiredPaidPeriods' => SubscriptionPayment::query()->where('status', 'paid')->where('billing_ends_at', '<=', $now)->count(),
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

    public function receipt(SubscriptionPayment $payment, InvoicePdfGenerator $pdfGenerator, Request $request): Response
    {
        abort_unless($payment->status === 'paid', 404);
        $disposition = $request->query('download') === '1' ? 'attachment' : 'inline';

        return response($pdfGenerator->generateSubscription($payment), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => $disposition.'; filename="'.$payment->receiptNumber().'.pdf"',
        ]);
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
