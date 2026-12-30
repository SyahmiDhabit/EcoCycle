<?php

namespace App\Services;

use App\Models\BusinessNotification;
use App\Models\InventoryTransaction;
use App\Models\Invoice;
use App\Models\Item;
use App\Models\MaterialExchange;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class DemoPaymentService
{
    public function __construct(
        private readonly InvoiceService $invoices,
        private readonly PlatformTransactionFeeService $fees,
    ) {}

    public function simulate(MaterialExchange $exchange, User $buyer): Invoice
    {
        DemoDatabase::assertIsolated();

        return DB::transaction(function () use ($exchange, $buyer): Invoice {
            $order = MaterialExchange::query()->whereKey($exchange->id)->lockForUpdate()->firstOrFail();
            if ($buyer->account_status !== 'approved' || $order->requester_business_id !== $buyer->id) {
                throw new RuntimeException('Only the approved buyer can simulate this payment.');
            }
            if ($order->payment_status === 'paid' && $order->invoice) {
                return $order->invoice;
            }
            if (in_array($order->payment_status, ['paid', 'refunded'], true)
                || in_array($order->status, ['cancelled', 'declined'], true) || $order->delivery_status === 'cancelled') {
                throw new RuntimeException('This order is not eligible for a Demo payment.');
            }

            $item = Item::query()->whereKey($order->item_id)->lockForUpdate()->first();
            if (! $item || $order->resolvedListingType() !== 'buy' || $item->is_free
                || ($item->reusability ?? 'reusable') !== 'reusable') {
                throw new RuntimeException('Only reusable Sell orders are eligible for Demo payment.');
            }
            if ($item->isPermanentlySoldOut() || $item->status !== 'active'
                || (float) $order->quantity <= 0 || (float) $item->quantity < (float) $order->quantity) {
                throw new RuntimeException('Insufficient stock available for this Demo order.');
            }

            $unitPrice = (float) $order->unit_price > 0 ? (float) $order->unit_price : (float) $item->price;
            $totals = $this->invoices->calculateTotals((float) $order->quantity, $unitPrice);
            if ($totals['amount_sen'] < 200) {
                throw new RuntimeException('Stripe MYR payments require a minimum total amount of RM 2.00.');
            }

            $payment = Payment::query()->where('material_exchange_id', $order->id)->lockForUpdate()->first();
            if ($payment && in_array($payment->status, ['paid', 'refunded'], true)) {
                throw new RuntimeException('This payment has already been settled.');
            }
            if ($payment && $payment->material_subtotal !== null && $payment->platform_fee_rate !== null && $payment->platform_fee_amount !== null) {
                $quote = ['subtotal' => $payment->material_subtotal, 'rate' => $payment->platform_fee_rate,
                    'fee' => $payment->platform_fee_amount, 'total' => $payment->amount];
            } else {
                $quote = $this->fees->quote($order, $unitPrice, $order->created_at);
            }

            $paidAt = now();
            $values = [
                'buyer_business_id' => $buyer->id, 'seller_business_id' => $order->provider_business_id,
                'currency' => 'myr', 'amount' => $quote['total'], 'material_subtotal' => $quote['subtotal'],
                'platform_fee_rate' => $quote['rate'], 'platform_fee_amount' => $quote['fee'],
                'status' => 'paid', 'paid_at' => $paidAt,
            ];
            if ($payment) {
                $payment->update($values);
            } else {
                $payment = Payment::create(['material_exchange_id' => $order->id, ...$values]);
            }

            $reference = 'DEMO-SIMULATED-ORDER-'.$order->id;
            $order->update([
                'unit_price' => $unitPrice, 'total_price' => $totals['total'],
                'payment_status' => 'paid', 'payment_reference' => $reference, 'paid_at' => $paidAt,
                'status' => 'confirmed', 'delivery_status' => 'confirmed',
            ]);
            $remaining = round((float) $item->quantity - (float) $order->quantity, 2);
            $item->update(['quantity' => $remaining, 'status' => $remaining <= 0 ? 'sold' : 'active']);
            InventoryTransaction::create([
                'business_id' => $order->provider_business_id, 'inventory_item_id' => $item->id,
                'transaction_type' => 'stock_out', 'quantity_change' => -(float) $order->quantity,
                'quantity_after' => $remaining, 'notes' => $reference.' — local simulation; no Stripe charge.',
            ]);
            $order->recordStatusChange('confirmed', $buyer->id, 'LOCAL DEMO: Payment simulated locally. No Stripe payment was processed.');
            $invoice = $this->invoices->generateForOrder($order, $payment);
            $invoice->update(['payment_reference' => $reference]);

            foreach ([$buyer->id, $order->provider_business_id] as $businessId) {
                BusinessNotification::send($businessId, 'LOCAL DEMO: Payment simulated',
                    $reference.'. This is a local simulation, not a Stripe payment.', 'payment', '/business/invoices/'.$invoice->id);
            }

            return $invoice;
        });
    }
}
