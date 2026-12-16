<?php

namespace App\Services;

use App\Models\BusinessSubscription;
use App\Models\MaterialExchange;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Carbon\CarbonImmutable;
use DateTimeInterface;

class PlatformTransactionFeeService
{
    public function __construct(private readonly SubscriptionService $subscriptions) {}

    /** @return array{subtotal: float, rate: float, fee: float, total: float, total_sen: int} */
    public function quote(MaterialExchange $exchange, float $unitPrice, ?DateTimeInterface $effectiveAt = null): array
    {
        $subtotalSen = (int) round(max(0, (float) $exchange->quantity) * max(0, $unitPrice) * 100);
        $isFree = in_array($exchange->resolvedListingType(), ['free', 'lend'], true)
            || (bool) $exchange->item?->is_free || $subtotalSen === 0;
        $planCode = $isFree
            ? 'free'
            : ($effectiveAt === null
                ? $this->subscriptions->current($exchange->provider)->plan_code
                : $this->planCodeAt($exchange->provider, $effectiveAt));
        $rate = $isFree ? 0.0 : (float) SubscriptionPlan::findOrFail($planCode)->transaction_fee_rate;
        $feeSen = (int) round($subtotalSen * $rate / 100);

        return [
            'subtotal' => (float) ($subtotalSen / 100),
            'rate' => $rate,
            'fee' => (float) ($feeSen / 100),
            'total' => (float) (($subtotalSen + $feeSen) / 100),
            'total_sen' => $subtotalSen + $feeSen,
        ];
    }

    private function planCodeAt(User $business, DateTimeInterface $effectiveAt): string
    {
        $effectiveTime = CarbonImmutable::instance($effectiveAt)
            ->setTimezone(MalaysiaTimeFormatter::TIMEZONE);

        $paidPlanCode = SubscriptionPayment::query()
            ->where('business_id', $business->id)
            ->where('status', 'paid')
            ->whereNotNull('billing_starts_at')
            ->whereNotNull('billing_ends_at')
            ->where('billing_starts_at', '<=', $effectiveTime)
            ->where('billing_ends_at', '>', $effectiveTime)
            ->orderByDesc('billing_starts_at')
            ->value('plan_code');

        if (is_string($paidPlanCode) && $paidPlanCode !== '') {
            return $paidPlanCode;
        }

        $subscription = BusinessSubscription::query()
            ->where('business_id', $business->id)
            ->first();

        if (
            $subscription
            && $subscription->plan_code !== 'free'
            && $subscription->started_at?->lte($effectiveTime)
            && ($subscription->expires_at === null || $subscription->expires_at->gt($effectiveTime))
        ) {
            return $subscription->plan_code;
        }

        return 'free';
    }
}
