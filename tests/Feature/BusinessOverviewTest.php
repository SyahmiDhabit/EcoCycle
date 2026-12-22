<?php

namespace Tests\Feature;

use App\Models\InventoryItem;
use App\Models\MaterialExchange;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BusinessOverviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_overview_uses_only_the_current_business_and_completed_paid_sales(): void
    {
        $business = User::factory()->create(['account_status' => 'approved']);
        $otherBusiness = User::factory()->create(['account_status' => 'approved']);
        $reusable = InventoryItem::create([
            'business_id' => $business->id, 'name' => 'Pallets', 'category' => 'Wood',
            'quantity' => 10, 'unit' => 'pcs', 'reusability' => 'reusable', 'status' => 'active',
        ]);
        InventoryItem::create([
            'business_id' => $business->id, 'name' => 'Scraps', 'category' => 'Wood',
            'quantity' => 5, 'unit' => 'kg', 'reusability' => 'not_reusable', 'status' => 'in_stock',
        ]);
        InventoryItem::create([
            'business_id' => $otherBusiness->id, 'name' => 'Other material', 'category' => 'Wood',
            'quantity' => 7, 'unit' => 'pcs', 'reusability' => 'reusable', 'status' => 'active',
        ]);
        foreach ([
            ['status' => 'completed', 'payment_status' => 'paid', 'total_price' => 120],
            ['status' => 'completed', 'payment_status' => 'refunded', 'total_price' => 90],
            ['status' => 'pending', 'payment_status' => 'paid', 'total_price' => 40],
        ] as $order) {
            MaterialExchange::create($order + [
                'item_id' => $reusable->id,
                'provider_business_id' => $business->id,
                'requester_business_id' => $otherBusiness->id,
                'item_name' => 'Pallets',
                'quantity' => 1,
                'unit' => 'pcs',
                'listing_type' => 'buy',
            ]);
        }

        $this->actingAs($business)->get(route('business.dashboard'))
            ->assertOk()
            ->assertViewHas('overview', function (array $overview): bool {
                return $overview['sales_rm'] === 160.0
                    && $overview['inventory_count'] === 2
                    && $overview['reusable_count'] === 1
                    && $overview['waste_count'] === 1
                    && $overview['order_count'] === 3
                    && array_sum(array_column($overview['monthly_transactions'], 'sales')) === 160.0
                    && array_sum(array_column($overview['monthly_transactions'], 'purchases')) === 0.0;
            });
    }
}
