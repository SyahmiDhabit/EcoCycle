<?php

namespace Tests\Feature;

use App\Models\Administrator;
use App\Models\MaterialExchange;
use App\Models\MarketplaceListing;
use App\Models\Payment;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\PlatformTransactionFeeService;
use App\Services\InvoiceService;
use App\Services\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlatformTransactionFeeTest extends TestCase
{
    use RefreshDatabase;

    public function test_fee_follows_active_seller_plan_and_free_material_has_no_fee(): void
    {
        $seller = User::factory()->create(['account_status' => 'approved']);
        $buyer = User::factory()->create(['account_status' => 'approved']);
        $subscription = app(SubscriptionService::class)->current($seller);
        $exchange = new MaterialExchange([
            'provider_business_id' => $seller->id,
            'requester_business_id' => $buyer->id,
            'listing_type' => 'buy',
            'quantity' => 2,
        ]);
        $exchange->setRelation('provider', $seller);

        $fees = app(PlatformTransactionFeeService::class);
        $this->assertSame(['subtotal' => 100.0, 'rate' => 3.0, 'fee' => 3.0, 'total' => 103.0, 'total_sen' => 10300], $fees->quote($exchange, 50));

        $subscription->update(['plan_code' => 'plus', 'expires_at' => now()->addMonth()]);
        $this->assertSame(1.5, $fees->quote($exchange, 50)['fee']);

        $subscription->update(['plan_code' => 'premium', 'expires_at' => now()->addMonth()]);
        $this->assertSame(0.0, $fees->quote($exchange, 50)['fee']);

        $exchange->listing_type = 'free';
        $this->assertSame(0.0, $fees->quote($exchange, 50)['fee']);
        $this->assertSame(0.0, $fees->quote($exchange, 50)['rate']);
    }

    public function test_admin_revenue_counts_only_paid_fee_snapshots_and_can_update_future_rates(): void
    {
        $seller = User::factory()->create(['account_status' => 'approved']);
        $buyer = User::factory()->create(['account_status' => 'approved']);
        $item = MarketplaceListing::create([
            'business_id' => $seller->id,
            'title' => 'Reusable paper',
            'name' => 'Reusable paper',
            'description' => 'Clean reusable paper',
            'category' => 'Paper',
            'quantity' => 2,
            'unit' => 'pcs',
            'price' => 100,
            'is_free' => false,
            'listing_type' => 'buy',
            'reusability' => 'reusable',
            'condition' => 'Used',
            'status' => 'active',
        ]);
        $exchange = MaterialExchange::create([
            'item_id' => $item->id,
            'provider_business_id' => $seller->id,
            'requester_business_id' => $buyer->id,
            'listing_type' => 'buy',
            'quantity' => 1,
            'unit' => 'pcs',
            'unit_price' => 100,
            'total_price' => 100,
            'status' => 'pending',
            'payment_status' => 'pending',
        ]);
        Payment::create([
            'material_exchange_id' => $exchange->id,
            'buyer_business_id' => $buyer->id,
            'seller_business_id' => $seller->id,
            'amount' => 103,
            'material_subtotal' => 100,
            'platform_fee_rate' => 3,
            'platform_fee_amount' => 3,
            'status' => 'pending',
        ]);

        $admin = Administrator::create(['name' => 'Fee admin', 'email' => 'fee-admin@example.test', 'password' => 'password']);
        $this->actingAs($admin, 'admin')->get(route('admin.subscriptions'))->assertOk()->assertSee('Platform transaction fee revenue')->assertSee('RM 0.00')
            ->assertViewHas('chargedPurchases', fn (array $counts): bool => array_sum($counts) === 0);

        $exchange->payment->update(['status' => 'paid', 'paid_at' => now()]);
        $exchange->update(['payment_status' => 'paid']);
        $invoice = app(InvoiceService::class)->generateForOrder($exchange, $exchange->payment);
        $url = route('admin.subscriptions.marketplace.receipt', $exchange->payment);
        $this->actingAs($admin, 'admin')->get(route('admin.subscriptions'))->assertOk()->assertSee('RM 3.00')
            ->assertSee($url)
            ->assertViewHas('rateSummary', fn (array $summary): bool => $summary['3.00'] === ['count' => 1, 'fees' => 3.0])
            ->assertViewHas('feeTrend', fn (array $trend): bool => count($trend) === 6 && end($trend) === 3.0)
            ->assertViewHas('chargedPurchases', fn (array $counts): bool => count($counts) === 6 && end($counts) === 1);

        $this->get($url)->assertOk()->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'inline; filename="'.$invoice->invoice_number.'.pdf"');
        $exchange->payment->update(['platform_fee_amount' => 0, 'platform_fee_rate' => 0]);
        $this->get($url)->assertNotFound();
        $this->get(route('admin.subscriptions'))->assertOk()
            ->assertDontSee($url)
            ->assertViewHas('rateSummary', fn (array $summary): bool => $summary['0.00']['count'] === 1)
            ->assertViewHas('chargedPurchases', fn (array $counts): bool => array_sum($counts) === 0);
        $exchange->payment->update(['platform_fee_amount' => 3, 'platform_fee_rate' => 3]);
        $this->actingAs($admin, 'admin')->patch(route('admin.subscriptions.fee.update', 'free'), ['transaction_fee_rate' => '2.50'])->assertRedirect();
        $this->assertEquals(2.5, (float) SubscriptionPlan::findOrFail('free')->transaction_fee_rate);
        $this->assertEquals(3.0, (float) $exchange->payment->fresh()->platform_fee_amount);
    }

    public function test_admin_must_confirm_valid_rates_before_saving_them_together(): void
    {
        $admin = Administrator::create(['name' => 'Fee admin', 'email' => 'fee-admin@example.test', 'password' => 'password']);
        $url = route('admin.subscriptions.fees.update');
        $rates = ['free' => '2.50', 'plus' => '1.25'];

        $this->actingAs($admin, 'admin')->patch($url, ['rates' => $rates])->assertSessionHasErrors('confirmed');
        $this->patch($url, ['confirmed' => 1, 'rates' => ['free' => '2.50', 'plus' => '101']])
            ->assertSessionHasErrors('rates.plus');
        $this->assertSame('3.00', SubscriptionPlan::findOrFail('free')->transaction_fee_rate);

        $this->patch($url, ['confirmed' => 1, 'rates' => $rates])->assertSessionHasNoErrors();
        foreach ($rates as $code => $rate) {
            $this->assertSame($rate, SubscriptionPlan::findOrFail($code)->transaction_fee_rate);
        }
    }
}
