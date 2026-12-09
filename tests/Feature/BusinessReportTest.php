<?php

namespace Tests\Feature;

use App\Models\Administrator;
use App\Models\Item;
use App\Models\MaterialExchange;
use App\Models\Payment;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BusinessReportTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        if (config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:') {
            throw new \LogicException('Report tests require isolated in-memory SQLite.');
        }
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-11-29 12:00:00'));
        Http::preventStrayRequests();
    }

    public function test_guests_and_unapproved_businesses_cannot_read_reports(): void
    {
        $this->get('/business/reports')->assertRedirect(route('login'));
        $user = User::factory()->create(['account_status' => 'pending']);
        $this->actingAs($user)->get('/business/reports')->assertRedirect(route('business.pending'));
    }

    public function test_actual_payments_are_exact_separate_by_currency_and_scoped_to_the_company(): void
    {
        $seller = $this->company('Seller');
        $buyer = $this->company('Buyer');
        foreach (['0.10', '0.20'] as $amount) {
            $this->pay($this->order($seller, $buyer, ['total_price' => '999.00']), $amount);
        }
        $this->pay($this->order($seller, $buyer), '4.25', 'usd');
        $this->pay($this->order($buyer, $seller), '7.30');
        $this->pay($this->order($buyer, $this->company('Unrelated')), '800.00');
        $response = $this->actingAs($seller)->get('/business/reports?period=month')->assertOk();
        $this->assertSame(['MYR' => 30, 'USD' => 425], $response['paidSalesByCurrency']);
        $this->assertSame(['MYR' => 730], $response['paidPurchasesByCurrency']);
        $this->assertSame(30, array_sum($response['financialTrends']['MYR']['sales']));
        $this->assertCount(4, $response['recentTransactions']);
        $response->assertSee('MYR 0.30')->assertSee('USD 4.25')->assertSee('Counterparty')->assertSee('Recorded paid amount');
    }

    public function test_ledger_includes_older_orders_paid_in_range_once_and_supports_roles(): void
    {
        $seller = $this->company('Seller');
        $buyer = $this->company('Buyer');
        $old = $this->order($seller, $buyer, ['created_at' => '2026-10-01 10:00:00']);
        $this->pay($old, '12.00');
        $this->pay($this->order($seller, $buyer), '2.00');
        $this->pay($this->order($buyer, $seller), '3.00');
        $response = $this->actingAs($seller)->get('/business/reports?period=month&role=sales')->assertOk();
        $this->assertSame(2, $response['totalTransactions']);
        $this->assertCount(2, $response['recentTransactions']);
        $this->assertSame(1400, $response['paidSalesByCurrency']['MYR']);
        $this->assertSame(1, substr_count($response->getContent(), 'data-order-id="'.$old->id.'"'));
        $this->get('/business/reports?period=month&role=purchases')->assertOk()->assertViewHas('recentTransactions', fn ($rows): bool => $rows->count() === 1);
    }

    public function test_non_myr_only_payments_still_render_their_own_chart_and_data(): void
    {
        $seller = $this->company('Seller');
        $this->pay($this->order($seller, $this->company('Buyer')), '4.25', 'usd');
        $this->actingAs($seller)->get('/business/reports?period=month')->assertOk()
            ->assertSee('data-currency="USD"', false)->assertSee('USD 4.25')
            ->assertViewHas('paidSalesByCurrency', ['USD' => 425])->assertViewHas('totalSalesRevenue', 0.0);
    }

    public function test_unverified_refunded_cancelled_and_free_orders_do_not_inflate_revenue(): void
    {
        $seller = $this->company('Seller');
        $buyer = $this->company('Buyer');
        $this->order($seller, $buyer);
        $this->pay($this->order($seller, $buyer), '10.00', 'myr', ['status' => 'refunded']);
        $this->pay($this->order($seller, $buyer, ['status' => 'cancelled']), '10.00');
        $this->pay($this->order($seller, $buyer, ['payment_status' => 'pending']), '10.00');
        $this->pay($this->order($seller, $buyer, ['listing_type' => 'free', 'total_price' => '0.00']), '10.00');
        $this->pay($this->order($seller, $buyer), '10.00', 'myr', ['paid_at' => null]);
        $this->pay($this->order($seller, $buyer), '10.00', '');
        $response = $this->actingAs($seller)->get('/business/reports?period=month')->assertOk();
        $this->assertSame([], $response['paidSalesByCurrency']);
        $this->assertSame([], $response['financialTrends']);
        $response->assertSee('No paid transaction activity for this period.')->assertSee('No verified paid amount');
    }

    public function test_chart_tables_hide_only_zero_activity_rows_without_removing_chart_periods(): void
    {
        $seller = $this->company('Seller');
        $buyer = $this->company('Buyer');
        $this->pay($this->order($seller, $buyer), '1.25', 'myr', ['paid_at' => '2026-11-05 12:00:00']);
        $this->pay($this->order($buyer, $seller), '2.50', 'myr', ['paid_at' => '2026-11-06 12:00:00']);
        $response = $this->actingAs($seller)->get('/business/reports?period=month')->assertOk();
        $document = new \DOMDocument;
        $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new \DOMXPath($document);
        $rows = $xpath->query('//table[contains(@class, "report-trend-data")]/tbody/tr');
        $this->assertCount(2, $rows);
        $this->assertStringContainsString('5 Nov 2026', $rows->item(0)->textContent);
        $this->assertStringContainsString('6 Nov 2026', $rows->item(1)->textContent);
        $this->assertStringContainsString('MYR 0.00', $rows->item(0)->textContent);
        $canvas = $xpath->query('//canvas[@data-currency="MYR"]')->item(0);
        $series = json_decode($canvas->getAttribute('data-series'), true, flags: JSON_THROW_ON_ERROR);
        $this->assertCount(29, $series['Sales revenue']);
        $this->assertSame(0, $series['Sales revenue']['4 Nov 2026']);
        $this->assertEquals(1.25, array_sum($series['Sales revenue']));
        $this->assertEquals(2.5, array_sum($series['Purchase spending']));
        $this->assertSame(['MYR' => 125], $response['paidSalesByCurrency']);
        $this->assertSame(['MYR' => 250], $response['paidPurchasesByCurrency']);
    }

    public function test_custom_dates_include_last_second_and_exclude_next_day(): void
    {
        $seller = $this->company('Seller');
        $buyer = $this->company('Buyer');
        foreach (['2026-11-02 00:00:00', '2026-11-03 23:59:59', '2026-11-04 00:00:00'] as $date) {
            $this->pay($this->order($seller, $buyer), '1.25', 'myr', ['paid_at' => $date]);
        }
        $response = $this->actingAs($seller)->get('/business/reports?period=custom&from=2026-11-02&to=2026-11-03')->assertOk();
        $this->assertSame(['MYR' => 250], $response['paidSalesByCurrency']);
        $this->assertCount(2, $response['recentTransactions']);
        $this->get('/business/reports?period=custom&from=2000-01-01&to=2026-11-29')->assertOk()->assertViewHas('period', 'week')->assertSee('at most 10 years');
    }

    public function test_printable_ledger_is_not_limited_to_eight_and_escapes_labels(): void
    {
        $seller = $this->company('Seller');
        $buyer = $this->company('<script>unsafe()</script>');
        for ($index = 0; $index < 11; $index++) {
            $this->order($seller, $buyer, ['item_name' => '<img src=x onerror=alert(1)>']);
        }
        $response = $this->actingAs($seller)->get('/business/reports?period=month')->assertOk();
        $this->assertCount(11, $response['recentTransactions']);
        $response->assertSee(e($buyer->business_name), false)->assertDontSee($buyer->business_name, false)
            ->assertDontSee('<img src=x onerror=alert(1)>', false)->assertSee('window.print()', false);
        $this->get('/business/reports?period=custom&from=2025-01-01&to=2025-01-02')->assertOk()
            ->assertSee('No sales or purchases match this period and role.');
    }

    public function test_admin_traded_materials_keep_units_separate_and_ignore_unfulfilled_or_unpaid_purchases(): void
    {
        $seller = $this->company('Seller');
        $buyer = $this->company('Buyer');
        $first = $this->order($seller, $buyer, ['quantity' => '1.25']);
        $this->pay($first, '10.00');
        $this->pay($this->order($seller, $buyer, ['item_id' => $first->item_id, 'quantity' => '2.35']), '10.00');
        $this->pay($this->order($seller, $buyer, ['item_id' => $first->item_id, 'quantity' => '4.00', 'unit' => 'L']), '10.00');
        $this->order($seller, $buyer, ['quantity' => '900.00']);
        $this->pay($this->order($seller, $buyer, ['delivery_status' => 'confirmed', 'status' => 'accepted']), '10.00');
        $this->pay($this->order($seller, $buyer), '10.00', 'myr', ['status' => 'refunded']);
        $this->order($seller, $buyer, ['listing_type' => 'free', 'total_price' => '0.00', 'payment_status' => 'free', 'quantity' => '5.50']);
        $this->actingAs(Administrator::create(['name' => 'Admin', 'email' => 'admin@ecocycle.test', 'password' => 'test-password']), 'admin');
        $response = $this->get('/admin/reports?period=month')->assertOk()->assertSee('Most Traded Materials');
        $rows = $response['mostTradedMaterials'];
        $this->assertCount(3, $rows);
        $this->assertSame(2, $rows[0]['transactions']);
        $this->assertSame(360, $rows[0]['quantity']);
        $this->assertSame('kg', $rows[0]['unit']);
        $this->assertSame(400, collect($rows)->firstWhere('unit', 'L')['quantity']);
        $this->get('/admin/reports?period=month&payment_status=pending')->assertOk()->assertViewHas('mostTradedMaterials', []);
        $this->get('/admin/reports?period=custom&from=2025-01-01&to=2025-01-02')->assertOk()->assertSee('No completed trades match this period and filters.');
        $this->get('/admin/reports?period=month&business_id='.$this->company('Other')->id)->assertOk()->assertViewHas('mostTradedMaterials', []);
    }

    private function company(string $name): User
    {
        return User::factory()->create(['business_name' => $name, 'account_status' => 'approved']);
    }

    private function order(User $seller, User $buyer, array $overrides = []): MaterialExchange
    {
        $item = Item::create(['business_id' => $seller->id, 'name' => 'Paper', 'category' => 'Paper', 'quantity' => '50.00', 'unit' => 'kg', 'price' => '10.00', 'status' => 'active', 'listing_type' => 'buy']);
        $order = MaterialExchange::create(['item_id' => $item->id, 'provider_business_id' => $seller->id, 'requester_business_id' => $buyer->id,
            'item_name' => 'Paper', 'quantity' => '1.00', 'unit' => 'kg', 'total_price' => '10.00', 'listing_type' => 'buy',
            'status' => 'completed', 'delivery_status' => 'completed', 'payment_status' => 'paid', 'created_at' => now(), ...$overrides]);
        if (isset($overrides['created_at'])) {
            $order->created_at = $overrides['created_at'];
            $order->save();
        }

        return $order;
    }

    private function pay(MaterialExchange $order, string $amount, string $currency = 'myr', array $overrides = []): Payment
    {
        return Payment::create(['material_exchange_id' => $order->id, 'buyer_business_id' => $order->requester_business_id,
            'seller_business_id' => $order->provider_business_id, 'amount' => $amount, 'currency' => $currency, 'status' => 'paid', 'paid_at' => now(), ...$overrides]);
    }
}
