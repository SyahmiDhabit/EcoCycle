<?php

namespace App\Http\Controllers;

use App\Models\MaterialExchange;
use App\Models\Payment;
use App\Models\User;
use App\Services\DemoPaymentService;
use App\Services\InvoiceService;
use App\Services\PlatformTransactionFeeService;
use App\Services\StripePaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use RuntimeException;

class StripePaymentController extends Controller
{
    public function __construct(
        private readonly StripePaymentService $stripeService,
        private readonly InvoiceService $invoiceService,
        private readonly PlatformTransactionFeeService $fees,
    ) {}

    private function checkApproved(): void
    {
        abort_unless(Auth::user()->account_status === 'approved', 403, 'Your business application must be approved first.');
    }

    /**
     * Order Review & Pay Now confirmation screen for the buyer.
     */
    public function review(MaterialExchange $exchange): View|RedirectResponse
    {
        $this->checkApproved();
        /** @var User $business */
        $business = Auth::user();

        abort_unless($exchange->requester_business_id === $business->id, 403, 'Only the buyer can access checkout for this order.');

        $exchange->load(['item', 'provider', 'requester', 'invoice', 'payments']);

        if ($exchange->payment_status === 'paid' && $exchange->invoice) {
            return redirect()->route('business.invoices.show', $exchange->invoice)
                ->with('status', "Order {$exchange->resolvedOrderReference()} is already paid.");
        }

        $unitPrice = (float) $exchange->unit_price > 0
            ? (float) $exchange->unit_price
            : (float) ($exchange->item?->price ?? 0);

        $totals = $this->invoiceService->calculateTotals((float) $exchange->quantity, $unitPrice);
        $feeQuote = $this->fees->quote($exchange, $unitPrice, $exchange->created_at);
        $feeSnapshot = $exchange->payments->first(fn (Payment $payment): bool => $payment->platform_fee_rate !== null
            && $payment->material_subtotal !== null
            && $payment->platform_fee_amount !== null
        );
        if ($feeSnapshot) {
            $feeQuote = [
                'subtotal' => (float) $feeSnapshot->material_subtotal,
                'rate' => (float) $feeSnapshot->platform_fee_rate,
                'fee' => (float) $feeSnapshot->platform_fee_amount,
                'total' => (float) $feeSnapshot->amount,
            ];
        }
        $sellerAddress = $this->invoiceService->resolveSellerAddress($exchange);

        return view('business.invoices.checkout', [
            'business' => $business,
            'exchange' => $exchange,
            'totals' => $totals,
            'feeQuote' => $feeQuote,
            'unitPrice' => $unitPrice,
            'sellerAddress' => $sellerAddress,
            'stripePublishableKey' => (string) config('services.stripe.key', ''),
            'stripeCurrency' => strtoupper((string) config('services.stripe.currency', 'myr')),
        ]);
    }

    /**
     * Initiate a server-side Stripe Checkout Session and redirect buyer to Stripe.
     */
    public function checkout(Request $request, MaterialExchange $exchange, DemoPaymentService $demoPayments): RedirectResponse
    {
        $this->checkApproved();
        /** @var User $business */
        $business = Auth::user();

        abort_unless($exchange->requester_business_id === $business->id, 403, 'Only the buyer can pay for this order.');

        if ($exchange->payment_status === 'paid') {
            if ($exchange->invoice) {
                return redirect()->route('business.invoices.show', $exchange->invoice)
                    ->with('status', 'This order has already been paid.');
            }

            return redirect()->route('business.invoices.index', ['tab' => 'orders'])
                ->with('status', 'This order has already been paid.');
        }

        $successUrl = route('business.payments.stripe.success').'?session_id={CHECKOUT_SESSION_ID}';
        $cancelUrl = route('business.payments.stripe.cancel', $exchange);

        try {
            if (config('demo.enabled')) {
                $invoice = $demoPayments->simulate($exchange, $business);

                return redirect()->route('business.invoices.show', $invoice)
                    ->with('status', 'LOCAL DEMO: Payment simulated. No Stripe charge was made. Your Demo receipt is ready.');
            }
            $result = $this->stripeService->createCheckoutSession($exchange, $business, $successUrl, $cancelUrl);
        } catch (RuntimeException $e) {
            return back()->withErrors(['payment' => $e->getMessage()]);
        }

        return redirect()->away($result['checkout_url']);
    }

    /**
     * Return URL after Stripe Checkout completion.
     * Synchronously verifies the session with Stripe API and fulfills the order immediately,
     * ensuring immediate invoice/receipt generation and stock deduction without waiting for webhooks.
     */
    public function success(Request $request): RedirectResponse
    {
        $this->checkApproved();
        /** @var User $business */
        $business = Auth::user();

        $sessionId = trim((string) $request->query('session_id', ''));
        if ($sessionId === '') {
            return redirect()->route('business.invoices.index', ['tab' => 'orders'])
                ->with('status', 'Checkout session returned. Order payment status is verified automatically via Stripe.');
        }

        $payment = Payment::query()
            ->with(['exchange.invoice'])
            ->where('stripe_checkout_session_id', $sessionId)
            ->first();

        if (! $payment || $payment->buyer_business_id !== $business->id) {
            abort(403, 'Unauthorized payment session access.');
        }

        $exchange = $payment->exchange;

        // Synchronously verify and fulfill with Stripe API if not already marked paid
        if (! $exchange || $exchange->payment_status !== 'paid' || ! $exchange->invoice) {
            $invoice = $this->stripeService->verifyAndFulfillSession($sessionId);
            if ($invoice) {
                return redirect()->route('business.invoices.show', $invoice)
                    ->with('status', "Payment verified via Stripe. Receipt {$invoice->invoice_number} is ready.");
            }
        }

        $exchange?->refresh();

        if ($exchange && $exchange->payment_status === 'paid' && $exchange->invoice) {
            return redirect()->route('business.invoices.show', $exchange->invoice)
                ->with('status', "Payment verified via Stripe. Receipt {$exchange->invoice->invoice_number} is ready.");
        }

        return redirect()->route('business.invoices.index', ['tab' => 'orders'])
            ->with('status', 'Payment submitted to Stripe. Your status will automatically update to Paid and generate your PDF receipt once Stripe verification completes.');
    }

    /**
     * Manually trigger Stripe payment verification for an order.
     */
    public function verifyPayment(MaterialExchange $exchange): RedirectResponse
    {
        $this->checkApproved();
        /** @var User $business */
        $business = Auth::user();

        abort_unless(
            $exchange->requester_business_id === $business->id || $exchange->provider_business_id === $business->id,
            403,
            'Unauthorized order access.'
        );

        $exchange->loadMissing(['latestPayment', 'invoice']);

        if ($exchange->payment_status === 'paid' && $exchange->invoice) {
            return back()->with('status', "Order {$exchange->resolvedOrderReference()} is already confirmed as PAID. Receipt {$exchange->invoice->invoice_number} is available.");
        }

        $sessionId = (string) ($exchange->latestPayment?->stripe_checkout_session_id ?? '');
        if ($sessionId !== '') {
            $invoice = $this->stripeService->verifyAndFulfillSession($sessionId);
            if ($invoice) {
                return back()->with('status', "Payment verified with Stripe! Order {$exchange->resolvedOrderReference()} is confirmed as PAID.");
            }
        }

        return back()->with('status', "Payment status checked with Stripe. Order {$exchange->resolvedOrderReference()} is currently pending.");
    }

    /**
     * Return URL when the buyer cancels Stripe Checkout.
     */
    public function cancel(Request $request, MaterialExchange $exchange): RedirectResponse
    {
        $this->checkApproved();
        /** @var User $business */
        $business = Auth::user();

        abort_unless($exchange->requester_business_id === $business->id, 403, 'Only the buyer can cancel checkout for this order.');

        if (! in_array($exchange->payment_status, ['paid', 'refunded'], true)) {
            Payment::query()
                ->where('material_exchange_id', $exchange->id)
                ->where('status', 'pending')
                ->update([
                    'status' => 'cancelled',
                ]);

            $exchange->update([
                'payment_status' => 'cancelled',
            ]);
        }

        return redirect()->route('business.orders.checkout', $exchange)
            ->withErrors(['payment' => 'Payment was cancelled. You may review the order details and click Pay Now whenever you are ready.']);
    }
}
