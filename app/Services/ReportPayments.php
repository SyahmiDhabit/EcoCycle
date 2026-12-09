<?php

namespace App\Services;

use App\Models\MaterialExchange;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

final class ReportPayments
{
    public static function eligible(Builder $query): Builder
    {
        return $query->where('payment_status', 'paid')->where('listing_type', 'buy')->where('total_price', '>', 0)
            ->where(fn (Builder $query): Builder => $query->whereNull('status')->orWhereNotIn('status', ['cancelled', 'declined']))
            ->where(fn (Builder $query): Builder => $query->whereNull('delivery_status')->orWhere('delivery_status', '!=', 'cancelled'));
    }

    public static function usable(Builder $query): Builder
    {
        return $query->where('status', 'paid')->where('amount', '>', 0)->whereNotNull('paid_at')
            ->whereNotNull('currency')->whereRaw("TRIM(currency) <> ''");
    }

    public static function inPeriod(Builder $query, CarbonImmutable $start, CarbonImmutable $end): Builder
    {
        return self::eligible($query)->whereHas('payment', fn (Builder $payment): Builder => self::usable($payment)
            ->where('paid_at', '>=', $start)->where('paid_at', '<', $end->addDay()))->with('payment');
    }

    public static function settled(MaterialExchange $order): bool
    {
        $payment = $order->payment;

        return $order->payment_status === 'paid' && $order->listing_type === 'buy' && (float) $order->total_price > 0
            && ! in_array($order->status, ['cancelled', 'declined'], true) && $order->delivery_status !== 'cancelled'
            && $payment !== null && $payment->status === 'paid' && self::minorUnits((string) $payment->amount) > 0
            && $payment->paid_at !== null && trim((string) $payment->currency) !== '';
    }

    public static function minorUnits(string $decimal): int
    {
        $negative = str_starts_with($decimal, '-');
        [$whole, $fraction] = array_pad(explode('.', ltrim($decimal, '-'), 2), 2, '');
        $value = ((int) $whole * 100) + (int) str_pad(substr($fraction, 0, 2), 2, '0');

        return $negative ? -$value : $value;
    }
}
