<?php

namespace App\Services;

use App\Models\MaterialExchange;
use App\Models\SubscriptionPlan;

class PlatformTransactionFeeService
{
    public function __construct(private readonly SubscriptionService $subscriptions) {}

    /** @return array{subtotal: float, rate: float, fee: float, total: float, total_sen: int} */
    public function quote(MaterialExchange $exchange, float $unitPrice): array
    {
        $subtotalSen = (int) round(max(0, (float) $exchange->quantity) * max(0, $unitPrice) * 100);
        $isFree = in_array($exchange->resolvedListingType(), ['free', 'lend'], true)
            || (bool) $exchange->item?->is_free || $subtotalSen === 0;
        $planCode = $isFree ? 'free' : $this->subscriptions->current($exchange->provider)->plan_code;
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
}
