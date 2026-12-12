<?php

namespace App\Http\Controllers;

use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\InvoicePdfGenerator;
use App\Services\SubscriptionPaymentService;
use App\Services\SubscriptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use RuntimeException;

class BusinessSubscriptionController extends Controller
{
    public function __construct(
        private readonly SubscriptionService $subscriptions,
        private readonly SubscriptionPaymentService $payments,
    ) {}

    public function index(): View
    {
        /** @var User $business */
        $business = Auth::user();
        $subscription = $this->subscriptions->current($business);

        return view('business.subscriptions.index', [
            'business' => $business,
            'subscription' => $subscription,
            'plans' => SubscriptionPlan::query()->orderBy('monthly_price')->get(),
            'payments' => SubscriptionPayment::query()->with('plan')->where('business_id', $business->id)->latest()->paginate(10),
        ]);
    }

    public function checkout(SubscriptionPlan $plan): RedirectResponse
    {
        /** @var User $business */
        $business = Auth::user();

        try {
            $result = $this->payments->createCheckout(
                $business,
                $plan,
                route('business.subscription.success').'?session_id={CHECKOUT_SESSION_ID}',
                route('business.subscription.index')
            );
        } catch (RuntimeException $exception) {
            return back()->withErrors(['subscription' => $exception->getMessage()]);
        }

        return redirect()->away($result['checkout_url']);
    }

    public function success(Request $request): RedirectResponse
    {
        /** @var User $business */
        $business = Auth::user();
        $sessionId = trim((string) $request->query('session_id', ''));
        if ($sessionId !== '' && $this->payments->verifySession($sessionId, $business)) {
            return redirect()->route('business.subscription.index')->with('status', 'Your subscription payment was verified and your plan is active.');
        }

        return redirect()->route('business.subscription.index')->with('status', 'Your payment is still being verified. Your plan will update after Stripe confirms payment.');
    }

    public function receipt(SubscriptionPayment $payment, InvoicePdfGenerator $pdfGenerator, Request $request): Response
    {
        abort_unless($payment->business_id === Auth::id() && $payment->status === 'paid', 404);
        $pdf = $pdfGenerator->generateSubscription($payment);
        $disposition = $request->query('download') === '1' ? 'attachment' : 'inline';

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => $disposition.'; filename="'.$payment->receiptNumber().'.pdf"',
        ]);
    }
}
