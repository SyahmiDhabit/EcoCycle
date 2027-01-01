<?php

namespace Tests\Feature;

use App\Models\Administrator;
use App\Models\Invoice;
use App\Models\Item;
use App\Models\MarketplaceListing;
use App\Models\MarketplaceReview;
use App\Models\MaterialExchange;
use App\Models\Payment;
use App\Models\User;
use App\Models\WasteRecord;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminReportTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        if (config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:') {
            throw new \LogicException('Admin report tests require isolated in-memory SQLite.');
        }
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-11-29 12:00:00'));
        Http::preventStrayRequests();
    }

    public function test_admin_can_open_the_original_free_order_receipt_from_reports(): void
    {
        $seller = $this->business('Receipt seller');
        $buyer = $this->business('Receipt buyer');
        $order = $this->order($seller, $buyer, [
            'listing_type' => 'free', 'payment_status' => 'free', 'total_price' => '0.00', 'unit_price' => '0.00',
        ]);
        $invoice = app(\App\Services\InvoiceService::class)->generateForOrder($order);
        $url = route('admin.reports.receipt', $invoice);

        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs($buyer)->get($url)->assertRedirect(route('login'));

        $this->signInAdmin();
        $this->get(route('admin.reports'))->assertOk()->assertSee($url);
        $response = $this->get($url)->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'inline; filename="'.$invoice->invoice_number.'.pdf"');

        $this->assertStringStartsWith('%PDF-', $response->getContent());
        $this->assertStringContainsString($invoice->invoice_number, $response->getContent());
    }

    public function test_admin_dashboard_summarizes_confirmed_marketplace_purchases_by_payment_month(): void
    {
        $this->signInAdmin();
        $seller = $this->business('Dashboard seller');
        $buyer = $this->business('Dashboard buyer');
        $order = $this->order($seller, $buyer, ['created_at' => '2026-08-01 09:00:00']);
        $this->payment($order, ['amount' => '15.25', 'paid_at' => '2026-11-03 10:00:00']);
        $this->payment($this->order($seller, $buyer), ['amount' => '10.50', 'paid_at' => '2026-05-01 09:00:00']);
        $this->payment($this->order($seller, $buyer), ['status' => 'refunded']);
        $this->order($seller, $buyer, ['payment_status' => 'pending']);

        $response = $this->get(route('admin.dashboard'))->assertOk()->assertSee('RM 25.75');
        $summary = $response->viewData('marketplaceSummary');

        $this->assertSame(2575, $summary['amount']);
        $this->assertSame(2, $summary['orders']);
        $this->assertCount(6, $summary['months']);
        $this->assertSame(['amount' => 1525, 'orders' => 1], $summary['months']['Nov 2026']);
        $this->assertSame(['amount' => 0, 'orders' => 0], $summary['months']['Aug 2026']);
    }

    public function test_admin_inventory_shows_purchase_quantity_and_can_unpublish_a_company_item(): void
    {
        $seller = $this->business('Inventory Seller');
        $buyer = $this->business('Inventory Buyer');
        $order = $this->order($seller, $buyer, ['quantity' => '2.50']);
        $item = Item::findOrFail($order->item_id);
        $remove = route('admin.inventory.remove', [$seller, $item]);

        $this->actingAs($buyer)->patchJson($remove)->assertUnauthorized();
        $this->signInAdmin();

        $this->get(route('admin.inventory'))->assertOk()->assertSee('Inventory Seller')->assertSee('View Items');
        $response = $this->get(route('admin.inventory.show', $seller))->assertOk()->assertSee('Stock overview');
        $this->assertSame(1, (int) $response->viewData('stockGroups')->get('In stock'));
        $this->assertEquals(2.5, $response->viewData('items')->first()->purchased_quantity);

        $item->replicate()->fill(['name' => 'Non-reusable offcuts', 'reusability' => 'not_reusable'])->save();

        $filtered = $this->get(route('admin.inventory.show', [$seller, 'reusability' => 'not_reusable']))
            ->assertOk()->assertSee('Material reusability')->assertSee('Non-reusable offcuts');
        $this->assertSame(1, $filtered->viewData('items')->total());
        $this->assertSame(1, (int) $filtered->viewData('reusabilityGroups')->get('reusable'));
        $this->assertSame('not_reusable', $filtered->viewData('items')->first()->reusability);

        $this->get(route('admin.inventory.show', [$seller, 'reusability' => 'reusable']))
            ->assertOk()->assertDontSee('Non-reusable offcuts');

        $this->patch(route('admin.inventory.remove', [$buyer, $item]))->assertNotFound();
        $this->patch($remove)->assertRedirect(route('admin.inventory.show', $seller));

        $this->assertDatabaseHas('item', ['id' => $item->id, 'status' => 'inactive']);
        $this->assertDatabaseHas('material_exchange', ['id' => $order->id, 'item_id' => $item->id]);
        $this->assertFalse(MarketplaceListing::query()->visibleInMarketplace()->whereKey($item->id)->exists());
    }

    public function test_admin_can_rank_buyer_reviews_and_remove_feedback_without_changing_the_rating(): void
    {
        $seller = $this->business('Rated Seller');
        $buyer = $this->business('Review Buyer');
        $other = $this->business('Unrelated Company');
        $order = $this->order($seller, $buyer);
        $review = MarketplaceReview::create([
            'item_id' => $order->item_id,
            'material_exchange_id' => $order->id,
            'seller_business_id' => $seller->id,
            'reviewer_business_id' => $buyer->id,
            'rating' => 5,
            'comment' => 'Text to moderate',
            'exchange_type' => 'buy',
        ]);

        $url = route('admin.reviews.feedback', [$seller, $review]);
        $this->actingAs($buyer)->patchJson($url)->assertUnauthorized();
        $this->signInAdmin();
        $response = $this->get(route('admin.reviews'))->assertOk()->assertSee('Top companies by buyer rating');
        $this->assertSame($seller->id, $response->viewData('ranking')->first()->id);
        $this->get(route('admin.reviews.show', [$seller, 'role' => 'buyer']))->assertSee('Text to moderate')->assertDontSee('Given as buyer');
        $this->get(route('admin.reviews.show', [$buyer, 'role' => 'buyer']))->assertDontSee('Text to moderate');
        $this->get(route('admin.reviews.show', $seller))->assertSee('Text to moderate');
        $this->patch(route('admin.reviews.feedback', [$other, $review]))->assertNotFound();
        $this->patch(route('admin.reviews.feedback', [$buyer, $review]))->assertNotFound();
        $editUrl = route('admin.reviews.feedback.update', [$seller, $review]);
        $this->get(route('admin.reviews.show', $seller))->assertSee('Edit feedback');
        $this->put(route('admin.reviews.feedback.update', [$other, $review]), ['comment' => 'Invalid target'])->assertNotFound();
        $this->put($editUrl, ['comment' => 'x'])->assertSessionHasErrorsIn('feedback_'.$review->id, ['comment']);
        $this->from(route('admin.reviews.show', $seller))
            ->put($editUrl, ['comment' => 'Moderated feedback', 'rating' => 1])
            ->assertRedirect(route('admin.reviews.show', $seller));
        $this->assertDatabaseHas('marketplace_review', ['id' => $review->id, 'comment' => 'Moderated feedback', 'rating' => 5]);
        $this->patch($url)->assertRedirect(route('admin.reviews.show', $seller));
        $this->assertDatabaseHas('marketplace_review', ['id' => $review->id, 'comment' => '', 'rating' => 5]);
    }

    public function test_guest_cannot_access_admin_reports(): void
    {
        $this->get(route('admin.reports'))->assertRedirect(route('login'));
    }

    public function test_business_login_does_not_grant_access_to_admin_reports(): void
    {
        $business = $this->business('Business viewer');

        $this->actingAs($business)->get(route('admin.reports'))->assertRedirect(route('login'));
    }

    public function test_admin_can_view_empty_reports_without_fabricated_statistics(): void
    {
        $this->signInAdmin();

        $response = $this->get(route('admin.reports'));

        $response->assertOk()->assertViewIs('admin.reports.index')
            ->assertSee('data-theme-scope="admin"', false)
            ->assertViewHas('metrics', [
                'businesses' => 0, 'orders' => 0, 'paidTransactions' => 0, 'items' => 0, 'paidByCurrency' => [], 'missingPayments' => 0,
            ])
            ->assertSee('No orders match these filters.')
            ->assertSee('No waste records match these filters.')
            ->assertSee('No paid transactions in this period')
            ->assertSee('No transaction activity for this period')
            ->assertSee('No order activity for this period.')
            ->assertSee('No material records for this period.')
            ->assertSee('No waste records for this period.');
        $this->assertSame(0, $this->activityTableCount($response->getContent()));
        Http::assertNothingSent();
    }

    public function test_payments_for_older_orders_still_show_activity_when_no_orders_were_created_in_the_period(): void
    {
        $this->signInAdmin();
        $seller = $this->business('Payment activity seller');
        $buyer = $this->business('Payment activity buyer');
        $order = $this->order($seller, $buyer, ['created_at' => '2026-10-15 09:00:00']);
        $this->payment($order);

        $response = $this->get(route('admin.reports'));

        $response->assertOk()->assertDontSee('No transaction activity for this period')
            ->assertSee('No order activity for this period.');
        $this->assertSame(0, $response['metrics']['orders']);
        $this->assertSame(1, $response['metrics']['paidTransactions']);
        $this->assertSame(0, array_sum($response['charts']['trend']['orders']));
        $this->assertSame(1, array_sum($response['charts']['trend']['paid']));
        $this->assertSame(1, $this->activityTableCount($response->getContent()));
    }

    public function test_yearly_activity_uses_monthly_buckets_without_combining_orders_and_payments(): void
    {
        $this->signInAdmin();
        $seller = $this->business('Monthly activity seller');
        $buyer = $this->business('Monthly activity buyer');
        $january = $this->order($seller, $buyer, ['created_at' => '2026-01-15 09:00:00', 'paid_at' => '2026-06-02 10:00:00']);
        $this->payment($january);
        $this->order($seller, $buyer, ['created_at' => '2026-06-01 10:00:00', 'payment_status' => 'pending']);

        $response = $this->get(route('admin.reports', ['period' => 'year']));

        $response->assertOk()->assertDontSee('No transaction activity for this period');
        $this->assertSame('month', $response['trendInterval']);
        $this->assertSame('Jan 2026', $response['charts']['trend']['labels'][0]);
        $this->assertSame(1, $response['charts']['trend']['orders'][0]);
        $this->assertSame(0, $response['charts']['trend']['paid'][0]);
        $this->assertSame(1, $response['charts']['trend']['orders'][5]);
        $this->assertSame(1, $response['charts']['trend']['paid'][5]);
        $this->assertSame(2, array_sum($response['charts']['trend']['orders']));
        $this->assertSame(1, array_sum($response['charts']['trend']['paid']));
        $this->assertSame(1, $this->activityTableCount($response->getContent()));
    }

    public function test_activity_tables_omit_only_zero_periods_and_keep_order_only_and_payment_only_rows(): void
    {
        $this->signInAdmin();
        $seller = $this->business('Activity seller');
        $buyer = $this->business('Activity buyer');
        $order = $this->order($seller, $buyer, ['created_at' => '2026-11-05 10:00:00']);
        $this->payment($order, ['paid_at' => '2026-11-06 10:00:00']);

        $response = $this->get(route('admin.reports', ['period' => 'month']))->assertOk();

        $document = new \DOMDocument;
        $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $rows = (new \DOMXPath($document))->query('//table[@id="report-activity-data"]/tbody/tr');
        $this->assertCount(2, $rows);
        $this->assertSame('05/11/2026', $rows->item(0)->firstChild->textContent);
        $this->assertSame('06/11/2026', $rows->item(1)->firstChild->textContent);
        $this->assertSame('1', $rows->item(0)->childNodes->item(1)->textContent);
        $this->assertSame('0', $rows->item(0)->childNodes->item(2)->textContent);
        $this->assertSame('0', $rows->item(1)->childNodes->item(1)->textContent);
        $this->assertSame('1', $rows->item(1)->childNodes->item(2)->textContent);
        $this->assertCount(29, $response['charts']['trend']['labels']);
        $this->assertSame(0, $response['charts']['trend']['orders'][3]);
        $this->assertSame(0, $response['charts']['trend']['paid'][3]);
    }

    public function test_most_traded_uses_fulfilled_exchanges_and_combined_filters_without_mixing_units(): void
    {
        $this->signInAdmin();
        $seller = $this->business('Trading seller');
        $buyer = $this->business('Trading buyer');
        $first = $this->order($seller, $buyer, ['quantity' => '1.25', 'created_at' => '2026-11-25 00:00:00']);
        $this->payment($first, ['amount' => '0.10']);
        $this->payment($this->order($seller, $buyer, ['item_id' => $first->item_id, 'quantity' => '2.35']), ['amount' => '0.20']);
        $this->payment($this->order($seller, $buyer, ['item_id' => $first->item_id, 'quantity' => '4.00', 'unit' => 'L']), ['amount' => '3.00']);
        $this->payment($this->order($seller, $buyer, ['quantity' => '900.00', 'delivery_status' => 'preparing']), ['amount' => '5.00']);
        $this->payment($this->order($seller, $buyer, ['item_id' => $first->item_id, 'quantity' => '800.00', 'created_at' => '2026-10-01 10:00:00']));
        $other = $this->business('Unrelated seller');
        $this->payment($this->order($other, $this->business('Unrelated buyer'), ['quantity' => '700.00']));
        $this->order($seller, $buyer, ['listing_type' => 'lend', 'total_price' => '0.00', 'payment_status' => 'free', 'delivery_status' => 'returned', 'quantity' => '9.50', 'unit' => 'pcs']);
        $filters = ['period' => 'custom', 'from' => '2026-11-25', 'to' => '2026-11-29', 'business_id' => $buyer->id, 'payment_status' => 'paid'];

        $response = $this->get(route('admin.reports', $filters))->assertOk();

        $rows = $response['mostTradedMaterials'];
        $this->assertCount(2, $rows);
        $this->assertSame(['material' => 'Paper', 'item_id' => $first->item_id, 'unit' => 'kg', 'transactions' => 2, 'quantity' => 360], $rows[0]);
        $this->assertSame('L', $rows[1]['unit']);
        $this->assertSame(400, $rows[1]['quantity']);
        $this->assertSame(['MYR' => 2030], $response['metrics']['paidByCurrency']);
        $this->assertSame(5, $response['metrics']['paidTransactions']);
        $response->assertSee('Company: Trading buyer')->assertSee('Payment status: Paid');
        $filters['order_status'] = 'completed';
        $completed = $this->get(route('admin.reports', $filters))->assertOk();
        $this->assertSame(['MYR' => 1530], $completed['metrics']['paidByCurrency']);
        $this->assertSame($rows, $completed['mostTradedMaterials']);
        unset($filters['order_status']);
        $filters['payment_status'] = 'free';
        $free = $this->get(route('admin.reports', $filters))->assertOk();
        $this->assertSame([], $free['metrics']['paidByCurrency']);
        $this->assertCount(1, $free['mostTradedMaterials']);
        $this->assertSame('pcs', $free['mostTradedMaterials'][0]['unit']);
        $this->assertSame(950, $free['mostTradedMaterials'][0]['quantity']);
    }

    public function test_most_traded_retains_completed_legacy_orders_with_blank_delivery_status(): void
    {
        $this->signInAdmin();
        $seller = $this->business('Legacy seller');
        $buyer = $this->business('Legacy buyer');
        $legacy = $this->order($seller, $buyer, ['delivery_status' => '', 'quantity' => '1.25']);
        $this->payment($legacy);

        $response = $this->get(route('admin.reports'))->assertOk();

        $this->assertCount(1, $response['mostTradedMaterials']);
        $this->assertSame(1, $response['mostTradedMaterials'][0]['transactions']);
        $this->assertSame(125, $response['mostTradedMaterials'][0]['quantity']);
    }

    public function test_filters_with_no_matching_activity_render_empty_states_instead_of_zero_filled_tables(): void
    {
        $this->signInAdmin();
        $seller = $this->business('Filtered activity seller');
        $buyer = $this->business('Filtered activity buyer');
        $this->payment($this->order($seller, $buyer));

        $response = $this->get(route('admin.reports', [
            'period' => 'custom', 'from' => '2026-12-01', 'to' => '2026-12-31',
            'business_id' => $seller->id, 'order_status' => 'completed',
        ]));

        $response->assertOk()->assertSee('No transaction activity for this period')
            ->assertSee('No order activity for this period.')
            ->assertSee('No material records for this period.')
            ->assertSee('No waste records for this period.');
        $this->assertSame(0, $this->activityTableCount($response->getContent()));
        $this->assertSame(0, $response['metrics']['orders']);
        $this->assertSame(0, $response['metrics']['paidTransactions']);
    }

    public function test_admin_dashboard_links_to_reports_and_keeps_business_management(): void
    {
        $this->signInAdmin();

        $this->get(route('admin.dashboard'))->assertOk()
            ->assertSee('data-theme-scope="admin"', false)
            ->assertSee('href="'.route('admin.reports').'"', false)
            ->assertSee('Business Management')->assertSee('Welcome, Administrator');
    }

    public function test_business_dashboard_keeps_its_existing_theme_scope(): void
    {
        $business = $this->business('Business theme viewer');

        $this->actingAs($business)->get(route('business.dashboard'))->assertOk()
            ->assertDontSee('data-theme-scope="admin"', false)
            ->assertSee('/js/site-theme.js', false)
            ->assertSee('data-theme-toggle', false);
    }

    public function test_paid_value_counts_each_order_once_and_does_not_add_invoices_or_buyer_and_seller_totals(): void
    {
        $this->signInAdmin();
        $seller = $this->business('Seller');
        $buyer = $this->business('Buyer');
        $first = $this->order($seller, $buyer, ['total_price' => '0.10']);
        $payment = $this->payment($first);
        $this->payment($this->order($seller, $buyer, ['total_price' => '0.20']));
        $this->payment($this->order($seller, $buyer, ['total_price' => '0.10']));
        Invoice::create([
            'invoice_number' => 'TEST-REPORT-001', 'material_exchange_id' => $first->id, 'payment_id' => $payment->id,
            'seller_business_id' => $seller->id, 'buyer_business_id' => $buyer->id, 'item_name' => 'Paper',
            'quantity' => '1.00', 'unit' => 'kg', 'unit_price' => '0.10', 'total_amount' => '0.10', 'issued_at' => now(),
        ]);

        $response = $this->get(route('admin.reports'));

        $response->assertOk();
        $this->assertSame(3, $response['metrics']['paidTransactions']);
        $this->assertSame(['MYR' => 40], $response['metrics']['paidByCurrency']);
        $this->assertSame(3, $response['metrics']['orders']);
        $this->assertSame(3, array_sum($response['charts']['trend']['paid']));
        $this->assertDatabaseCount('payment', 3);
        $this->assertDatabaseCount('invoice', 1);
    }

    public function test_payment_value_uses_the_recorded_amount_and_separates_currencies(): void
    {
        $this->signInAdmin();
        $seller = $this->business('Currency seller');
        $buyer = $this->business('Currency buyer');
        $this->payment($this->order($seller, $buyer, ['total_price' => '20.00']), ['amount' => '12.34', 'currency' => 'myr']);
        $this->payment($this->order($seller, $buyer), ['amount' => '8.91', 'currency' => 'usd']);

        $response = $this->get(route('admin.reports'));

        $response->assertOk();
        $this->assertSame(['MYR' => 1234, 'USD' => 891], $response['metrics']['paidByCurrency']);
    }

    public function test_unpaid_cancelled_refunded_free_and_lending_orders_are_excluded_from_paid_value(): void
    {
        $this->signInAdmin();
        $seller = $this->business('Excluded seller');
        $buyer = $this->business('Excluded buyer');
        $this->payment($this->order($seller, $buyer, ['total_price' => '1.25']));
        $this->payment($this->order($seller, $buyer, ['payment_status' => 'pending']), ['status' => 'pending']);
        $this->payment($this->order($seller, $buyer, ['payment_status' => 'refunded']), ['status' => 'refunded']);
        $this->payment($this->order($seller, $buyer, ['status' => 'cancelled']));
        $this->payment($this->order($seller, $buyer, ['delivery_status' => 'cancelled']));
        $this->payment($this->order($seller, $buyer, ['listing_type' => 'free', 'total_price' => '0.00', 'payment_status' => 'free']), ['status' => 'free']);
        $this->payment($this->order($seller, $buyer, ['listing_type' => 'lend']));
        $this->payment($this->order($seller, $buyer), ['status' => 'failed']);
        $this->payment($this->order($seller, $buyer, ['payment_status' => 'pending']));

        $response = $this->get(route('admin.reports'));

        $response->assertOk();
        $this->assertSame(9, $response['metrics']['orders']);
        $this->assertSame(1, $response['metrics']['paidTransactions']);
        $this->assertSame(['MYR' => 125], $response['metrics']['paidByCurrency']);
    }

    public function test_missing_payment_records_and_payment_dates_are_reported_without_guessing_paid_value(): void
    {
        $this->signInAdmin();
        $seller = $this->business('Legacy seller');
        $buyer = $this->business('Legacy buyer');
        $this->order($seller, $buyer);
        $this->payment($this->order($seller, $buyer), ['paid_at' => null]);

        $response = $this->get(route('admin.reports'));

        $response->assertOk()->assertSee('2 order(s) marked paid have no usable paid payment record');
        $this->assertSame(0, $response['metrics']['paidTransactions']);
        $this->assertSame([], $response['metrics']['paidByCurrency']);
        $this->assertSame(2, $response['metrics']['missingPayments']);
    }

    public function test_date_range_includes_both_days_and_uses_payment_date_independently_of_order_creation(): void
    {
        $this->signInAdmin();
        $seller = $this->business('Dated seller');
        $buyer = $this->business('Dated buyer');
        $oldOrder = $this->order($seller, $buyer, ['created_at' => '2026-10-01 10:00:00', 'paid_at' => '2026-11-29 00:00:00']);
        $this->payment($oldOrder, ['paid_at' => '2026-11-29 00:00:00', 'amount' => '3.00']);
        $startOrder = $this->order($seller, $buyer, ['created_at' => '2026-11-29 00:00:00']);
        $this->payment($startOrder, ['paid_at' => '2026-11-28 23:59:59']);
        $endOrder = $this->order($seller, $buyer, ['created_at' => '2026-11-29 23:59:59']);
        $this->payment($endOrder, ['paid_at' => '2026-11-30 00:00:00']);
        $this->order($seller, $buyer, ['created_at' => '2026-11-30 00:00:00', 'payment_status' => 'pending']);

        $response = $this->get(route('admin.reports', ['period' => 'custom', 'from' => '2026-11-29', 'to' => '2026-11-29']));

        $response->assertOk();
        $this->assertSame(2, $response['metrics']['orders']);
        $this->assertSame(1, $response['metrics']['paidTransactions']);
        $this->assertSame(['MYR' => 300], $response['metrics']['paidByCurrency']);
        $this->assertSame(2, array_sum($response['charts']['trend']['orders']));
        $this->assertSame(1, array_sum($response['charts']['trend']['paid']));
    }

    public function test_payments_with_unknown_currency_are_excluded_instead_of_combined(): void
    {
        $this->signInAdmin();
        $seller = $this->business('Unknown currency seller');
        $buyer = $this->business('Unknown currency buyer');
        $this->payment($this->order($seller, $buyer), ['currency' => '']);

        $response = $this->get(route('admin.reports'));

        $response->assertOk();
        $this->assertSame([], $response['metrics']['paidByCurrency']);
        $this->assertSame(1, $response['metrics']['missingPayments']);
    }

    public function test_status_filters_and_charts_use_the_same_legacy_defaults_as_order_labels(): void
    {
        $this->signInAdmin();
        $seller = $this->business('Legacy status seller');
        $buyer = $this->business('Legacy status buyer');
        $legacy = $this->order($seller, $buyer, ['listing_type' => 'lend', 'delivery_status' => '', 'payment_status' => 'pending']);
        $this->order($seller, $buyer, ['delivery_status' => '', 'payment_status' => 'pending']);

        $response = $this->get(route('admin.reports', ['payment_status' => 'free', 'order_status' => 'confirmed']));

        $response->assertOk();
        $this->assertSame([$legacy->id], $response['orders']->pluck('id')->all());
        $this->assertSame(['Confirmed' => 1], $response['charts']['statuses']);
        $this->assertSame(0, $response['metrics']['paidTransactions']);
    }

    public function test_company_filter_includes_both_roles_without_bypassing_date_or_status_filters(): void
    {
        $this->signInAdmin();
        $company = $this->business('Selected company');
        $other = $this->business('Other company');
        $outsider = $this->business('Unrelated company');
        $this->payment($this->order($company, $other, ['total_price' => '10.00']));
        $this->payment($this->order($other, $company, ['total_price' => '20.00']));
        $this->payment($this->order($other, $outsider, ['total_price' => '30.00']));
        $this->payment($this->order($other, $company, ['delivery_status' => 'preparing', 'total_price' => '40.00']));
        $this->payment($this->order($other, $company, ['created_at' => '2026-10-01', 'paid_at' => '2026-10-01']), ['paid_at' => '2026-10-01']);

        $response = $this->get(route('admin.reports', ['business_id' => $company->id, 'order_status' => 'completed']));

        $response->assertOk();
        $this->assertSame(1, $response['metrics']['businesses']);
        $this->assertSame(2, $response['metrics']['orders']);
        $this->assertSame(['MYR' => 3000], $response['metrics']['paidByCurrency']);
        $this->assertSame(['Completed' => 2], $response['charts']['statuses']);
        $this->assertSame(2, $response['orders']->total());
    }

    public function test_payment_status_filter_is_applied_to_cards_trend_and_table(): void
    {
        $this->signInAdmin();
        $seller = $this->business('Status seller');
        $buyer = $this->business('Status buyer');
        $this->payment($this->order($seller, $buyer));
        $pending = $this->order($seller, $buyer, ['payment_status' => 'pending']);

        $response = $this->get(route('admin.reports', ['payment_status' => 'pending']));

        $response->assertOk();
        $response->assertDontSee('No transaction activity for this period');
        $this->assertSame(1, $this->activityTableCount($response->getContent()));
        $this->assertSame(1, $response['metrics']['orders']);
        $this->assertSame(0, $response['metrics']['paidTransactions']);
        $this->assertSame([$pending->id], $response['orders']->pluck('id')->all());
        $this->assertSame(1, array_sum($response['charts']['trend']['orders']));
    }

    public function test_shared_item_table_is_counted_once_and_waste_units_are_never_combined(): void
    {
        $this->signInAdmin();
        $company = $this->business('Waste company');
        $other = $this->business('Other waste company');
        Item::create(['business_id' => $company->id, 'name' => 'Paper surplus', 'quantity' => 10, 'unit' => 'kg', 'status' => 'active', 'reusability' => 'reusable', 'category' => 'Paper']);
        $waste = ['business_id' => $company->id, 'material_name' => 'Paper', 'waste_type' => 'Paper', 'recorded_at' => '2026-11-29'];
        WasteRecord::create([...$waste, 'quantity' => '100.10', 'unit' => 'kg', 'status' => 'recycled']);
        WasteRecord::create([...$waste, 'quantity' => '20.20', 'unit' => 'kg', 'status' => 'in_storage']);
        WasteRecord::create([...$waste, 'quantity' => '10.00', 'unit' => 'pcs', 'status' => 'in_storage']);
        WasteRecord::create([...$waste, 'quantity' => '8.00', 'unit' => 'L', 'status' => 'composted']);
        WasteRecord::create([...$waste, 'quantity' => '999.00', 'unit' => 'kg', 'status' => 'recycled', 'recorded_at' => '2026-10-01']);
        WasteRecord::create([...$waste, 'quantity' => '999.00', 'unit' => 'kg', 'status' => 'recycled', 'business_id' => $other->id]);

        $response = $this->get(route('admin.reports', ['business_id' => $company->id]));

        $response->assertOk();
        $this->assertSame(1, $response['metrics']['items']);
        $this->assertSame(['Paper' => 1], $response['charts']['categories']);
        $this->assertSame([
            'L' => ['quantity' => 800, 'finalized' => 800, 'records' => 1],
            'kg' => ['quantity' => 12030, 'finalized' => 10010, 'records' => 2],
            'pcs' => ['quantity' => 1000, 'finalized' => 0, 'records' => 1],
        ], $response['wasteByUnit']);
    }

    #[DataProvider('invalidFilters')]
    public function test_invalid_filters_show_an_error_and_use_safe_defaults(array $query, string $message): void
    {
        $this->signInAdmin();

        $response = $this->get(route('admin.reports', $query));

        $response->assertOk()->assertSee('Filters were invalid.')->assertSee($message);
        $this->assertSame(['period' => 'month'], $response['filters']);
    }

    public static function invalidFilters(): array
    {
        return [
            'invalid period' => [['period' => 'never'], 'The selected period is invalid.'],
            'missing dates' => [['period' => 'custom'], 'The from field is required.'],
            'malformed date' => [['period' => 'custom', 'from' => '2026-02-30', 'to' => '2026-11-29'], 'The from field must match the format Y-m-d.'],
            'reverse range' => [['period' => 'custom', 'from' => '2026-11-29', 'to' => '2026-11-01'], 'The to field must be a date after or equal to from.'],
            'oversized range' => [['period' => 'custom', 'from' => '2000-01-01', 'to' => '2026-11-29'], 'Choose a date range of at most 10 years.'],
            'nonexistent company' => [['business_id' => 999999], 'The selected business id is invalid.'],
            'invalid status' => [['order_status' => 'completed OR 1=1'], 'The selected order status is invalid.'],
            'invalid payment status' => [['payment_status' => 'anything'], 'The selected payment status is invalid.'],
            'invalid page' => [['page' => 0], 'The page field must be at least 1.'],
        ];
    }

    #[DataProvider('calendarPeriods')]
    public function test_calendar_periods_match_business_report_conventions(string $period, string $start): void
    {
        $this->signInAdmin();

        $response = $this->get(route('admin.reports', ['period' => $period]));

        $response->assertOk();
        $this->assertSame($start, $response['start']->toDateString());
        $this->assertSame('2026-11-29', $response['end']->toDateString());
    }

    public static function calendarPeriods(): array
    {
        return [
            'today' => ['day', '2026-11-29'],
            'week' => ['week', '2026-11-23'],
            'month' => ['month', '2026-11-01'],
            'quarter' => ['quarter', '2026-08-29'],
            'year' => ['year', '2026-01-01'],
        ];
    }

    public function test_pagination_preserves_filters_without_changing_aggregate_totals(): void
    {
        $this->signInAdmin();
        $seller = $this->business('Page seller');
        $buyer = $this->business('Page buyer');
        for ($index = 0; $index < 17; $index++) {
            $this->order($seller, $buyer, ['payment_status' => 'pending']);
        }

        $response = $this->get(route('admin.reports', ['business_id' => $seller->id, 'payment_status' => 'pending', 'page' => 2]));

        $response->assertOk();
        $this->assertSame(17, $response['metrics']['orders']);
        $this->assertSame(2, $response['orders']->count());
        $this->assertSame(17, $response['orders']->total());
        $response->assertSee('business_id='.$seller->id)->assertSee('payment_status=pending');
        $this->assertDatabaseCount('material_exchange', 17);
    }

    public function test_company_material_and_chart_labels_are_escaped(): void
    {
        $this->signInAdmin();
        $unsafe = '</script><script>alert("report")</script>';
        $seller = $this->business($unsafe);
        $buyer = $this->business('Safe buyer');
        $order = $this->order($seller, $buyer, ['item_name' => $unsafe]);
        $order->item->update(['category' => $unsafe]);

        $response = $this->get(route('admin.reports'));

        $response->assertOk()->assertSee(e($unsafe), false)->assertDontSee($unsafe, false);
        $this->assertSame(1, $response['charts']['categories'][$unsafe]);
    }

    public function test_pdf_download_includes_all_filtered_orders_across_pages(): void
    {
        $this->signInAdmin();
        $seller = $this->business('Selected PDF seller');
        $buyer = $this->business('PDF buyer');
        $other = $this->business('Unrelated PDF seller');
        for ($index = 0; $index < 19; $index++) {
            $this->order($seller, $buyer, ['order_reference' => sprintf('PDF-ORDER-%02d', $index), 'payment_status' => 'pending',
                'item_name' => str_repeat('Reclaimed material detail ', 8).sprintf('ROW-TAIL-%02d', $index)]);
        }
        $this->order($other, $buyer, ['order_reference' => 'EXCLUDED-COMPANY', 'payment_status' => 'pending']);
        $this->order($seller, $buyer, ['order_reference' => 'EXCLUDED-DATE', 'payment_status' => 'pending', 'created_at' => '2026-10-01']);
        $this->order($seller, $buyer, ['order_reference' => 'EXCLUDED-STATUS', 'payment_status' => 'pending', 'delivery_status' => 'preparing']);
        $this->order($seller, $buyer, ['order_reference' => 'EXCLUDED-PAYMENT']);
        $filters = ['period' => 'custom', 'from' => '2026-11-01', 'to' => '2026-11-29', 'business_id' => $seller->id,
            'order_status' => 'completed', 'payment_status' => 'pending', 'page' => 2];

        $response = $this->get(route('admin.reports.pdf', $filters));

        $response->assertOk()->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'attachment; filename="EcoCycle-Admin-Report-2026-11-01-2026-11-29.pdf"');
        $pdf = $response->getContent();
        $this->assertStringStartsWith('%PDF-1.4', $pdf);
        $this->assertStringContainsString('(NEW COMPANIES)', $pdf);
        $this->assertStringNotContainsString('(Metric)', $pdf);
        $this->assertStringContainsString('all 19 matching records', $pdf);
        $this->assertStringContainsString('Selected PDF seller', $pdf);
        for ($index = 0; $index < 19; $index++) {
            $this->assertStringContainsString(sprintf('PDF-ORDER-%02d', $index), $pdf);
        }
        preg_match_all('/stream\n(.*?)endstream/s', $pdf, $streams);
        for ($index = 0; $index < 19; $index++) {
            $reference = sprintf('PDF-ORDER-%02d', $index);
            $containingPages = array_values(array_filter($streams[1], static fn (string $stream): bool => str_contains($stream, $reference)));
            $this->assertCount(1, $containingPages);
            $this->assertStringContainsString(sprintf('ROW-TAIL-%02d', $index), $containingPages[0]);
        }
        foreach (['01/11/2026', '29/11/2026'] as $date) {
            $this->assertStringContainsString($date, $pdf);
        }
        foreach (['Transaction activity', 'Waste quantities', 'Most Traded Materials', 'COMPANY APPLICATION STATUS', 'MATERIAL RECORDS'] as $secondaryDetail) {
            $this->assertStringNotContainsString($secondaryDetail, $pdf);
        }
        foreach (['EXCLUDED-COMPANY', 'EXCLUDED-DATE', 'EXCLUDED-STATUS', 'EXCLUDED-PAYMENT'] as $reference) {
            $this->assertStringNotContainsString($reference, $pdf);
        }
        preg_match('/\/Type \/Pages \/Kids \[[^\]]*\] \/Count (\d+)/', $pdf, $pages);
        $this->assertGreaterThan(1, (int) $pages[1]);
        $this->assertDatabaseCount('material_exchange', 23);
    }

    public function test_an_exceptionally_tall_order_stays_on_one_page_without_losing_text_or_shrinking_the_font(): void
    {
        $this->signInAdmin();
        $seller = $this->business('Tall row seller');
        $buyer = $this->business('Tall row buyer');
        $this->order($seller, $buyer, ['order_reference' => 'TALL-ROW',
            'item_name' => str_repeat('Legacy material description ', 90).'END-OF-TALL-ROW']);

        $response = $this->get(route('admin.reports.pdf'));

        $response->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $pdf = $response->getContent();
        preg_match_all('/stream\n(.*?)endstream/s', $pdf, $streams);
        $rowPages = array_values(array_filter($streams[1], static fn (string $stream): bool => str_contains($stream, '(TALL-ROW)')));
        $this->assertCount(1, $rowPages);
        $this->assertStringContainsString('END-OF-TALL-ROW', $rowPages[0]);
        $this->assertStringContainsString('/F1 9.40 Tf', $rowPages[0]);
        preg_match_all('/\/MediaBox \[0 0 [\d.]+ ([\d.]+)\]/', $pdf, $sizes);
        $this->assertGreaterThan(595.28, max(array_map(floatval(...), $sizes[1])));
    }

    public function test_a_typical_nineteen_order_pdf_fits_within_four_pages_and_keeps_the_demo_notice(): void
    {
        $this->signInAdmin();
        config(['demo.enabled' => true]);
        $seller = $this->business('Melaka Reclaimed Materials Sdn Bhd');
        $buyer = $this->business('Seremban Sustainable Packaging Sdn Bhd');
        for ($index = 0; $index < 19; $index++) {
            $this->order($seller, $buyer, ['order_reference' => sprintf('COMPACT-ORDER-%02d', $index),
                'item_name' => 'Reclaimed corrugated cardboard offcuts', 'payment_status' => 'pending']);
        }

        $response = $this->get(route('admin.reports.pdf'));

        $response->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $pdf = $response->getContent();
        preg_match('/\/Type \/Pages \/Kids \[[^\]]*\] \/Count (\d+)/', $pdf, $pages);
        $this->assertLessThanOrEqual(4, (int) $pages[1]);
        $this->assertStringContainsString('LOCAL DEMO:', $pdf);
        preg_match_all('/stream\n(.*?)endstream/s', $pdf, $streams);
        for ($index = 0; $index < 19; $index++) {
            $this->assertSame(1, substr_count($pdf, sprintf('(COMPACT-ORDER-%02d)', $index)));
        }
        foreach (array_slice($streams[1], 1) as $continuation) {
            $this->assertStringContainsString('/F2 12.50 Tf', $continuation);
            $this->assertStringNotContainsString('/F2 18.00 Tf', $continuation);
            $this->assertStringContainsString('/F1 9.40 Tf', $continuation);
        }
    }

    public function test_pdf_requires_an_administrator(): void
    {
        $this->getJson(route('admin.reports.pdf'))->assertUnauthorized();
        $this->actingAs($this->business('Ordinary business'), 'web')
            ->getJson(route('admin.reports.pdf'))->assertUnauthorized();
    }

    public function test_pdf_uses_the_same_safe_defaults_for_invalid_filters_and_handles_empty_results(): void
    {
        $this->signInAdmin();

        $response = $this->get(route('admin.reports.pdf', ['period' => 'invalid', 'business_id' => '-1']));

        $response->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('Invalid filters: showing this month for all companies.', $response->getContent());
        $this->assertStringContainsString('all 0 matching records', $response->getContent());
        $this->assertStringContainsString('No records match these filters.', $response->getContent());
    }

    public function test_free_filter_keeps_borrowing_and_display_formats_preserve_currencies(): void
    {
        $this->signInAdmin();
        $seller = $this->business('Display seller');
        $buyer = $this->business('Display buyer');
        $this->order($seller, $buyer, ['order_reference' => 'FREE-CLAIM', 'listing_type' => 'free', 'total_price' => '0.00', 'payment_status' => 'free']);
        $this->order($seller, $buyer, ['order_reference' => 'BORROW-CLAIM', 'listing_type' => 'lend', 'total_price' => '0.00', 'payment_status' => 'free']);
        $this->payment($this->order($seller, $buyer, ['order_reference' => 'MYR-PURCHASE', 'total_price' => '1234.50']), ['currency' => 'myr']);
        $this->payment($this->order($seller, $buyer, ['order_reference' => 'USD-PURCHASE', 'total_price' => '20.00']), ['currency' => 'usd']);
        $this->order($seller, $buyer, ['order_reference' => 'UNKNOWN-CURRENCY', 'total_price' => '9.50']);

        $response = $this->get(route('admin.reports'));

        $response->assertOk()->assertSee('RM 1,234.50')->assertSee('USD 20.00')->assertSee('RM 0.00')
            ->assertSee('9.50 (currency not recorded)')->assertSee('Free / Borrow (RM 0.00)')
            ->assertSee('data-status="paid"', false)->assertSee('data-status="completed"', false);
        $this->assertSame(['MYR' => 123450, 'USD' => 2000], $response['metrics']['paidByCurrency']);
        $free = $this->get(route('admin.reports', ['payment_status' => 'free']))->assertOk();
        $this->assertSame(2, $free['orders']->total());
        $pdf = $this->get(route('admin.reports.pdf', ['payment_status' => 'free']))->assertOk()->getContent();
        $this->assertStringContainsString('FREE-CLAIM', $pdf);
        $this->assertStringContainsString('BORROW-CLAIM', $pdf);
        $this->assertStringNotContainsString('MYR-PURCHASE', $pdf);
    }

    private function signInAdmin(): void
    {
        $this->actingAs(Administrator::create(['name' => 'Report admin', 'email' => 'reports@ecocycle.test', 'password' => 'test-password']), 'admin');
    }

    private function activityTableCount(string $html): int
    {
        $document = new \DOMDocument;
        $document->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING);

        return (new \DOMXPath($document))->query('//article[.//canvas[@id="report-chart-trend"]]//table')->length;
    }

    private function business(string $name): User
    {
        return User::factory()->create(['business_name' => $name, 'account_status' => 'approved']);
    }

    /** @param array<string, mixed> $overrides */
    private function order(User $seller, User $buyer, array $overrides = []): MaterialExchange
    {
        $item = Item::create(['business_id' => $seller->id, 'name' => 'Paper', 'category' => 'Paper', 'quantity' => '10.00', 'unit' => 'kg', 'price' => '12.00', 'status' => 'active', 'listing_type' => 'buy', 'reusability' => 'reusable']);

        $order = MaterialExchange::create([
            'item_id' => $item->id, 'provider_business_id' => $seller->id, 'requester_business_id' => $buyer->id,
            'item_name' => 'Paper', 'quantity' => '1.00', 'unit' => 'kg', 'unit_price' => '12.00', 'total_price' => '12.00',
            'listing_type' => 'buy', 'status' => 'completed', 'delivery_status' => 'completed', 'payment_status' => 'paid',
            'paid_at' => now(), 'created_at' => now(), ...$overrides,
        ]);

        if (isset($overrides['created_at'])) {
            $order->created_at = $overrides['created_at'];
            $order->save();
        }

        return $order;
    }

    /** @param array<string, mixed> $overrides */
    private function payment(MaterialExchange $order, array $overrides = []): Payment
    {
        return Payment::create([
            'material_exchange_id' => $order->id, 'buyer_business_id' => $order->requester_business_id,
            'seller_business_id' => $order->provider_business_id, 'currency' => 'myr', 'amount' => $order->total_price,
            'status' => 'paid', 'paid_at' => $order->paid_at ?? now(), ...$overrides,
        ]);
    }
}
