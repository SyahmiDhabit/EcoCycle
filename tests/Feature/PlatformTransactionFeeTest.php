<?php

namespace Tests\Feature;

use App\Models\Administrator;
use App\Models\MaterialExchange;
use App\Models\MarketplaceListing;
use App\Models\Payment;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\PlatformTransactionFeeService;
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
        $this->actingAs($admin, 'admin')->get(route('admin.subscriptions'))->assertOk()->assertSee('Platform transaction fee revenue')->assertSee('RM 0.00');

        $exchange->payment->update(['status' => 'paid', 'paid_at' => now()]);
        $this->actingAs($admin, 'admin')->get(route('admin.subscriptions'))->assertOk()->assertSee('RM 3.00');
        $this->actingAs($admin, 'admin')->patch(route('admin.subscriptions.fee.update', 'free'), ['transaction_fee_rate' => '2.50'])->assertRedirect();
        $this->assertEquals(2.5, (float) SubscriptionPlan::findOrFail('free')->transaction_fee_rate);
        $this->assertEquals(3.0, (float) $exchange->payment->fresh()->platform_fee_amount);
    }
}
