<?php

namespace App\Services;

use App\Models\MaterialExchange;

final class AdminReportDisplay
{
    public static function currencyLabel(?string $currency): string
    {
        $currency = strtoupper(trim((string) $currency));

        return $currency === 'MYR' ? 'RM' : $currency;
    }

    public static function orderTotal(MaterialExchange $order): string
    {
        $currency = self::currencyLabel($order->payment?->currency);
        if ($currency === '' && $order->normalizedPaymentStatus() === 'free') {
            $currency = 'RM';
        }

        $amount = number_format((float) $order->total_price, 2);

        return $currency === '' ? $amount.' (currency not recorded)' : $currency.' '.$amount;
    }

    public static function paymentFilterLabel(string $status): string
    {
        return $status === 'free' ? 'Free / Borrow (RM 0.00)' : ucfirst($status);
    }

    public static function orderStatusKey(MaterialExchange $order): string
    {
        $status = array_search($order->deliveryStatusLabel(), MaterialExchange::DELIVERY_STATUS_LABELS, true);

        return is_string($status) ? $status : 'payment_pending';
    }
}
