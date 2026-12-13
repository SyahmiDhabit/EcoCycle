<?php

namespace App\Services;

use App\Models\BusinessNotification;
use App\Models\BusinessSubscription;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class SubscriptionPaymentService
{
    public function __construct(private readonly SubscriptionService $subscriptions) {}

    /** @return array{payment: SubscriptionPayment, checkout_url: string} */
    public function createCheckout(User $business, SubscriptionPlan $plan, string $successUrl, string $cancelUrl): array
    {
        if ($business->account_status !== 'approved' || $plan->code === 'free') {
            throw new RuntimeException('Only approved businesses may purchase a paid plan.');
        }

        $secret = trim((string) config('services.stripe.secret'));
        if ($secret === '') {
            throw new RuntimeException('Stripe is not configured.');
        }

        $payment = DB::transaction(function () use ($business, $plan): SubscriptionPayment {
            $current = $this->subscriptions->current($business);
            BusinessSubscription::query()->whereKey($current->id)->lockForUpdate()->firstOrFail();

            if ($this->rank($plan->code) < $this->rank($current->plan_code)) {
                throw new RuntimeException('A lower plan becomes available after your current paid plan expires.');
            }

            $pending = SubscriptionPayment::query()->where('business_id', $business->id)->where('status', 'pending')->latest()->lockForUpdate()->first();
            if ($pending) {
                if ($pending->checkout_expires_at !== null && $pending->checkout_expires_at->isPast()) {
                    $pending->update(['status' => 'expired']);
                } elseif ($pending->plan_code === $plan->code && $pending->checkout_url !== null) {
                    return $pending;
                } elseif ($pending->plan_code === $plan->code && $pending->created_at->lt(now()->subSeconds(30))) {
                    return $pending;
                } else {
                    throw new RuntimeException('A subscription checkout is already in progress. Complete it or wait for it to expire.');
                }
            }

            return SubscriptionPayment::create([
                'business_id' => $business->id,
                'plan_code' => $plan->code,
                'amount' => $plan->monthly_price,
                'status' => 'pending',
            ]);
        });

        if ($payment->checkout_url !== null && $payment->checkout_expires_at?->isFuture()) {
            return ['payment' => $payment, 'checkout_url' => $payment->checkout_url];
        }

        $amountSen = (int) round((float) $payment->amount * 100);
        $apiBase = rtrim((string) config('services.stripe.api_base', 'https://api.stripe.com/v1'), '/');
        try {
            $response = Http::withBasicAuth($secret, '')
                ->withHeaders(['Idempotency-Key' => 'ecocycle_subscription_'.$payment->id])
                ->asForm()->timeout(20)->post("{$apiBase}/checkout/sessions", [
                    'mode' => 'payment',
                    'success_url' => $successUrl,
                    'cancel_url' => $cancelUrl,
                    'customer_email' => $business->email,
                    'client_reference_id' => (string) $payment->id,
                    'metadata[payment_type]' => 'business_subscription',
                    'metadata[subscription_payment_id]' => (string) $payment->id,
                    'metadata[business_id]' => (string) $business->id,
                    'payment_intent_data[metadata][payment_type]' => 'business_subscription',
                    'payment_intent_data[metadata][subscription_payment_id]' => (string) $payment->id,
                    'line_items[0][price_data][currency]' => 'myr',
                    'line_items[0][price_data][unit_amount]' => (string) $amountSen,
                    'line_items[0][price_data][product_data][name]' => 'EcoCycle '.$plan->name.' monthly plan',
                    'line_items[0][quantity]' => '1',
                ]);
        } catch (ConnectionException) {
            throw new RuntimeException('Stripe is temporarily unavailable. Please try again shortly.');
        }

        if (! $response->successful()) {
            $payment->update(['status' => 'failed']);
            throw new RuntimeException((string) ($response->json('error.message') ?? 'Could not start Stripe Checkout. Please try again.'));
        }

        $sessionId = (string) $response->json('id', '');
        $checkoutUrl = (string) $response->json('url', '');
        if ($sessionId === '' || $checkoutUrl === '') {
            $payment->update(['status' => 'failed']);
            throw new RuntimeException('Stripe did not return a valid checkout session.');
        }

        $payment->update([
            'stripe_checkout_session_id' => $sessionId,
            'checkout_url' => $checkoutUrl,
            'checkout_expires_at' => CarbonImmutable::createFromTimestampUTC((int) $response->json('expires_at', time() + 1800))
                ->setTimezone(MalaysiaTimeFormatter::TIMEZONE),
        ]);

        return ['payment' => $payment, 'checkout_url' => $checkoutUrl];
    }

    public function verifySession(string $sessionId, User $business): bool
    {
        $payment = SubscriptionPayment::query()->where('stripe_checkout_session_id', $sessionId)->where('business_id', $business->id)->first();
        if (! $payment) {
            return false;
        }
        if ($payment->status === 'paid') {
            return true;
        }

        $secret = trim((string) config('services.stripe.secret'));
        if ($secret === '') {
            return false;
        }
        $apiBase = rtrim((string) config('services.stripe.api_base', 'https://api.stripe.com/v1'), '/');
        try {
            $response = Http::withBasicAuth($secret, '')->timeout(15)->get("{$apiBase}/checkout/sessions/{$sessionId}");
        } catch (ConnectionException) {
            return false;
        }

        return $response->successful() && $this->completePaidSession((array) $response->json(), null);
    }

    /** @param array<string, mixed> $event */
    public function handlesEvent(array $event): bool
    {
        $object = (array) ($event['data']['object'] ?? []);
        $metadata = (array) ($object['metadata'] ?? []);

        return ($metadata['payment_type'] ?? null) === 'business_subscription'
            || SubscriptionPayment::query()->where('stripe_checkout_session_id', (string) ($object['id'] ?? ''))->exists();
    }

    /** @param array<string, mixed> $event */
    public function processWebhookEvent(array $event): string
    {
        $type = (string) ($event['type'] ?? '');
        $session = (array) ($event['data']['object'] ?? []);
        $eventId = trim((string) ($event['id'] ?? '')) ?: null;

        if (in_array($type, ['checkout.session.completed', 'checkout.session.async_payment_succeeded'], true)) {
            $eventCreatedAt = isset($event['created']) && is_numeric($event['created']) ? (int) $event['created'] : null;

            return $this->completePaidSession($session, $eventId, $eventCreatedAt) ? 'subscription_paid' : 'subscription_awaiting_payment';
        }

        if (in_array($type, ['checkout.session.async_payment_failed', 'checkout.session.expired'], true)) {
            SubscriptionPayment::query()->where('stripe_checkout_session_id', (string) ($session['id'] ?? ''))
                ->where('status', 'pending')->update(['status' => $type === 'checkout.session.expired' ? 'expired' : 'failed']);

            return 'subscription_checkout_closed';
        }

        return 'subscription_event_ignored';
    }

    /** @param array<string, mixed> $session */
    private function completePaidSession(array $session, ?string $eventId, ?int $eventCreatedAt = null): bool
    {
        if (($session['payment_status'] ?? null) !== 'paid' || strtolower((string) ($session['currency'] ?? '')) !== 'myr') {
            return false;
        }

        $sessionId = (string) ($session['id'] ?? '');
        $metadata = (array) ($session['metadata'] ?? []);
        $paymentId = (int) ($metadata['subscription_payment_id'] ?? 0);

        $paidAt = $eventCreatedAt === null
            ? now()
            : CarbonImmutable::createFromTimestampUTC($eventCreatedAt)->setTimezone(MalaysiaTimeFormatter::TIMEZONE);

        return DB::transaction(function () use ($session, $sessionId, $paymentId, $eventId, $paidAt): bool {
            $payment = SubscriptionPayment::query()->whereKey($paymentId)->lockForUpdate()->first();
            if (! $payment || $payment->stripe_checkout_session_id !== $sessionId
                || (int) ($session['amount_total'] ?? -1) !== (int) round((float) $payment->amount * 100)
                || (int) (((array) ($session['metadata'] ?? []))['business_id'] ?? 0) !== $payment->business_id) {
                return false;
            }
            if ($payment->status === 'paid') {
                $updates = [];
                if ($eventId !== null && $payment->stripe_event_id === null) {
                    $updates['stripe_event_id'] = $eventId;
                }
                if ($payment->receipt_number === null) {
                    $updates['receipt_number'] = $payment->receiptNumber();
                }
                if ($payment->payment_method === 'Stripe Checkout' && count((array) ($session['payment_method_types'] ?? [])) === 1) {
                    $updates['payment_method'] = (string) $session['payment_method_types'][0];
                }
                if ($updates !== []) {
                    $payment->update($updates);
                }

                return true;
            }
            if ($payment->status !== 'pending') {
                return false;
            }

            $business = User::findOrFail($payment->business_id);
            $plan = SubscriptionPlan::findOrFail($payment->plan_code);
            $before = $this->subscriptions->current($business);
            if ($this->rank($plan->code) < $this->rank($before->plan_code)) {
                return false;
            }
            $previousExpiry = $before->expires_at;
            $isRenewal = $before->plan_code === $plan->code && $previousExpiry?->isFuture();
            $active = $this->subscriptions->activatePaidPlan($business, $plan, $paidAt);
            $payment->update([
                'status' => 'paid',
                'paid_at' => $paidAt,
                'receipt_number' => sprintf('ECS-%s-%06d', $paidAt->format('Y'), $payment->id),
                'billing_starts_at' => $isRenewal ? $previousExpiry : $active->started_at,
                'billing_ends_at' => $active->expires_at,
                'stripe_payment_intent_id' => is_string($session['payment_intent'] ?? null) ? $session['payment_intent'] : null,
                'stripe_event_id' => $eventId,
                'payment_method' => count((array) ($session['payment_method_types'] ?? [])) === 1
                    ? (string) $session['payment_method_types'][0]
                    : 'Stripe Checkout',
            ]);
            BusinessNotification::send(
                $business->id,
                'EcoCycle subscription active',
                "Your {$plan->name} subscription payment was verified. Your posting allowance follows your subscription billing cycle.",
                'subscription',
                '/business/subscription',
                'green'
            );

            return true;
        });
    }

    private function rank(string $planCode): int
    {
        return match ($planCode) {
            'premium' => 2,
            'plus' => 1,
            default => 0,
        };
    }
}
