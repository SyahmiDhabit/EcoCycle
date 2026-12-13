<?php

namespace Tests\Feature;

use App\Models\Administrator;
use App\Models\BusinessSubscription;
use App\Models\InventoryItem;
use App\Models\MarketplaceListing;
use App\Models\MarketplacePublication;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\StripePaymentService;
use App\Services\SubscriptionService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BusinessSubscriptionTest extends TestCase
{
    use RefreshDatabase;

    private function approvedBusiness(): User
    {
        return User::factory()->create(['account_status' => 'approved']);
    }

    /** @return array<string, mixed> */
    private function listingData(string $title): array
    {
        return [
            'title' => $title,
            'category' => 'Packaging & paper',
            'quantity' => 10,
            'unit' => 'pcs',
            'listing_type' => 'free',
            'reusability' => 'reusable',
            'condition' => 'Used',
        ];
    }

    public function test_approved_business_starts_free_and_only_first_marketplace_publication_uses_allowance(): void
    {
        $business = $this->approvedBusiness();
        $this->assertDatabaseHas('business_subscriptions', ['business_id' => $business->id, 'plan_code' => 'free', 'used_postings' => 0]);
        $this->actingAs($business)->get(route('business.subscription.index'))->assertOk()->assertSee('Business subscription');

        $inventory = InventoryItem::create([
            'business_id' => $business->id, 'name' => 'Stored material', 'title' => 'Stored material',
            'category' => 'Packaging & paper', 'quantity' => 10, 'unit' => 'pcs',
            'reusability' => 'reusable', 'listing_type' => 'free', 'is_free' => true, 'status' => 'in_stock',
        ]);
        $this->assertSame(0, app(SubscriptionService::class)->current($business)->used_postings);

        $this->actingAs($business)->post(route('business.inventory.publish', $inventory), ['listing_type' => 'free'])
            ->assertSessionHasNoErrors();
        $this->assertSame(1, app(SubscriptionService::class)->current($business)->used_postings);

        $this->actingAs($business)->post(route('business.listings.status', $inventory), ['status' => 'inactive'])->assertSessionHasNoErrors();
        $this->actingAs($business)->post(route('business.listings.status', $inventory), ['status' => 'active'])->assertSessionHasNoErrors();
        $this->assertSame(1, app(SubscriptionService::class)->current($business)->used_postings);
        $this->assertSame(1, MarketplacePublication::where('original_item_id', $inventory->id)->count());
    }

    public function test_all_publication_paths_share_five_post_limit_and_deletion_does_not_restore_it(): void
    {
        $business = $this->approvedBusiness();
        for ($number = 1; $number <= 5; $number++) {
            $this->actingAs($business)->post(route('business.marketplace.store'), $this->listingData("Reusable material {$number}"))
                ->assertSessionHasNoErrors();
        }
        $this->assertSame(5, app(SubscriptionService::class)->current($business)->used_postings);

        $this->actingAs($business)->from(route('business.marketplace'))
            ->post(route('business.marketplace.store'), $this->listingData('Blocked material'))
            ->assertSessionHasErrors('posting_limit');
        $this->assertDatabaseMissing('item', ['name' => 'Blocked material']);

        $first = MarketplaceListing::where('name', 'Reusable material 1')->firstOrFail();
        $this->actingAs($business)->delete(route('business.marketplace.destroy', $first))->assertRedirect();
        $this->assertSame(5, app(SubscriptionService::class)->current($business)->used_postings);

        $inventory = InventoryItem::create([
            'business_id' => $business->id, 'name' => 'Inventory only', 'title' => 'Inventory only',
            'category' => 'Packaging & paper', 'quantity' => 10, 'unit' => 'pcs',
            'reusability' => 'reusable', 'listing_type' => 'free', 'is_free' => true, 'status' => 'in_stock',
        ]);
        $this->actingAs($business)->from(route('business.inventory'))
            ->post(route('business.inventory.publish', $inventory), ['listing_type' => 'free'])
            ->assertSessionHasErrors('posting_limit');
        $this->assertSame('in_stock', $inventory->fresh()->status);

        $this->actingAs($business)->from(route('business.marketplace'))
            ->post(route('business.marketplace.store'), array_merge($this->listingData('Inventory route blocked'), ['inventory_item_id' => $inventory->id]))
            ->assertSessionHasErrors('posting_limit');
        $this->assertSame('in_stock', $inventory->fresh()->status);

        $this->actingAs($business)->from(route('business.listings'))
            ->post(route('business.listings.status', $inventory), ['status' => 'active'])
            ->assertSessionHasErrors('posting_limit');
        $this->assertSame('in_stock', $inventory->fresh()->status);

        $this->actingAs($business)->from(route('business.inventory'))
            ->post(route('business.inventory.store'), [
                'name' => 'Inventory may still be added', 'category' => 'Packaging & paper',
                'quantity' => 10, 'unit' => 'pcs', 'reusability' => 'reusable', 'condition' => 'Used',
                'listing_type' => 'free', 'publish_to_marketplace' => 1,
                'images' => [UploadedFile::fake()->image('material.jpg', 400, 400)],
            ])->assertSessionHasErrors('posting_limit');
        $this->assertDatabaseMissing('item', ['name' => 'Inventory may still be added']);
    }

    public function test_material_scanning_remains_available_after_posting_limit_is_used(): void
    {
        Storage::fake('public');
        config()->set('services.gemini.api_key', 'test-gemini-key');
        config()->set('services.gemini.photo_model', 'gemini-2.5-flash');
        Http::fake(['https://generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => json_encode([
                'suggested_category' => 'Cardboard',
                'suggested_reusability' => 'reusable',
                'classification_label' => 'Reusable',
                'reason' => 'Clean cardboard can be reused.',
                'recommended_actions' => ['Keep dry for reuse.'],
            ])]]]]],
        ], 200)]);

        $business = $this->approvedBusiness();
        for ($number = 1; $number <= 5; $number++) {
            $this->actingAs($business)->post(route('business.marketplace.store'), $this->listingData("Material {$number}"))
                ->assertSessionHasNoErrors();
        }

        $this->actingAs($business)->postJson(route('business.inventory.ai-analyze'), [
            'name' => 'Scanned cardboard',
            'description' => 'Clean surplus cardboard sheets',
            'quantity' => 10,
            'unit' => 'pcs',
            'condition' => 'Used',
            'images' => [UploadedFile::fake()->image('cardboard.jpg', 400, 400)],
        ])->assertOk()->assertJsonPath('success', true);

        $this->assertSame(5, app(SubscriptionService::class)->current($business)->used_postings);
    }

    public function test_newly_approved_business_gets_free_plan_and_grandfathered_listing_does_not_use_it(): void
    {
        $business = User::factory()->create(['account_status' => 'pending']);
        $this->assertDatabaseMissing('business_subscriptions', ['business_id' => $business->id]);
        $business->update(['account_status' => 'approved']);
        $this->assertDatabaseHas('business_subscriptions', ['business_id' => $business->id, 'plan_code' => 'free']);

        $listing = MarketplaceListing::create(array_merge($this->listingData('Earlier published material'), [
            'business_id' => $business->id, 'name' => 'Earlier published material', 'status' => 'active', 'is_free' => true,
        ]));
        MarketplacePublication::create([
            'business_id' => $business->id, 'item_id' => $listing->id, 'original_item_id' => $listing->id,
            'published_at' => now('UTC'), 'grandfathered' => true,
        ]);
        $this->actingAs($business)->post(route('business.listings.status', $listing), ['status' => 'inactive'])->assertSessionHasNoErrors();
        $this->actingAs($business)->post(route('business.listings.status', $listing), ['status' => 'active'])->assertSessionHasNoErrors();
        $this->assertSame(0, app(SubscriptionService::class)->current($business)->used_postings);
    }

    public function test_free_posting_allowance_resets_at_malaysia_calendar_month_boundary(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-31 23:58:00', 'Asia/Kuala_Lumpur'));
        $business = $this->approvedBusiness();
        $this->actingAs($business)->post(route('business.marketplace.store'), $this->listingData('December material'))->assertSessionHasNoErrors();
        $this->assertSame(1, app(SubscriptionService::class)->current($business)->used_postings);

        $this->travelTo(CarbonImmutable::parse('2027-01-01 00:01:00', 'Asia/Kuala_Lumpur'));
        $this->assertSame(0, app(SubscriptionService::class)->current($business)->used_postings);
        $this->actingAs($business)->post(route('business.marketplace.store'), $this->listingData('January material'))->assertSessionHasNoErrors();
        $this->assertSame(1, app(SubscriptionService::class)->current($business)->used_postings);
        $this->assertDatabaseHas('item', ['name' => 'December material', 'status' => 'active']);
    }

    public function test_paid_posting_allowance_stays_in_same_cycle_through_calendar_month_change(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-15 10:00:00', 'Asia/Kuala_Lumpur'));
        $business = $this->approvedBusiness();
        $service = app(SubscriptionService::class);
        $service->activatePaidPlan($business, SubscriptionPlan::findOrFail('plus'));
        $this->actingAs($business)->post(route('business.marketplace.store'), $this->listingData('Paid cycle material'))->assertSessionHasNoErrors();

        $this->travelTo(CarbonImmutable::parse('2027-01-01 00:01:00', 'Asia/Kuala_Lumpur'));
        $this->assertSame(1, $service->current($business)->used_postings);
        $service->activatePaidPlan($business, SubscriptionPlan::findOrFail('plus'));
        $this->assertSame(1, $service->current($business)->used_postings);

        $this->travelTo(CarbonImmutable::parse('2027-01-15 10:01:00', 'Asia/Kuala_Lumpur'));
        $this->assertSame('plus', $service->current($business)->plan_code);
        $this->assertSame(0, $service->current($business)->used_postings);
    }

    public function test_plus_allows_one_hundred_postings_and_premium_has_no_posting_cap(): void
    {
        $business = $this->approvedBusiness();
        $service = app(SubscriptionService::class);
        $service->activatePaidPlan($business, SubscriptionPlan::findOrFail('plus'));
        BusinessSubscription::query()->where('business_id', $business->id)->update(['used_postings' => 99]);

        $this->actingAs($business)->post(route('business.marketplace.store'), $this->listingData('Plus posting 100'))
            ->assertSessionHasNoErrors();
        $this->assertSame(100, $service->current($business)->used_postings);
        $this->actingAs($business)->post(route('business.marketplace.store'), $this->listingData('Plus posting 101'))
            ->assertSessionHasErrors('posting_limit');
        $this->assertDatabaseMissing('item', ['name' => 'Plus posting 101']);

        $service->activatePaidPlan($business, SubscriptionPlan::findOrFail('premium'));
        $this->assertSame(100, $service->current($business)->used_postings);
        $this->actingAs($business)->post(route('business.marketplace.store'), $this->listingData('Premium posting 101'))
            ->assertSessionHasNoErrors();
        $this->assertSame(101, $service->current($business)->used_postings);
    }

    public function test_free_calendar_cycle_resets_and_paid_upgrade_carries_usage_without_early_renewal_reset(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-15 10:00:00', 'Asia/Kuala_Lumpur'));
        $business = $this->approvedBusiness();
        $service = app(SubscriptionService::class);
        $this->actingAs($business)->post(route('business.marketplace.store'), $this->listingData('First'));
        $this->assertSame(1, $service->current($business)->used_postings);

        $plus = SubscriptionPlan::findOrFail('plus');
        $service->activatePaidPlan($business, $plus);
        $this->assertSame(1, $service->current($business)->used_postings);
        $oldExpiry = $service->current($business)->expires_at;
        $service->activatePaidPlan($business, $plus);
        $this->assertSame(1, $service->current($business)->used_postings);
        $this->assertTrue($service->current($business)->expires_at->gt($oldExpiry));

        $premium = SubscriptionPlan::findOrFail('premium');
        $service->activatePaidPlan($business, $premium);
        $this->assertSame(1, $service->current($business)->used_postings);
        $this->assertSame('premium', $service->current($business)->plan_code);

        $this->travelTo(CarbonImmutable::parse('2027-02-01 00:01:00', 'Asia/Kuala_Lumpur'));
        $this->assertSame('free', $service->current($business)->plan_code);
        $this->assertSame(0, $service->current($business)->used_postings);
        $this->assertDatabaseHas('item', ['name' => 'First', 'status' => 'active']);
    }

    public function test_stripe_verified_subscription_payment_activates_once_and_renewal_is_manual(): void
    {
        config()->set('services.stripe.secret', 'sk_test_fake');
        config()->set('services.stripe.webhook_secret', 'whsec_subscription_test');
        Http::fake(['https://api.stripe.com/v1/checkout/sessions' => Http::sequence()
            ->push(['id' => 'cs_test_subscription_1', 'url' => 'https://checkout.stripe.com/c/pay/subscription-1', 'expires_at' => time() + 1800], 200)
            ->push(['id' => 'cs_test_subscription_2', 'url' => 'https://checkout.stripe.com/c/pay/subscription-2', 'expires_at' => time() + 1800], 200)]);

        $business = $this->approvedBusiness();
        $this->actingAs($business)->post(route('business.marketplace.store'), $this->listingData('Carry usage into Plus'))->assertSessionHasNoErrors();
        $this->actingAs($business)->post(route('business.subscription.checkout', 'plus'))
            ->assertRedirect('https://checkout.stripe.com/c/pay/subscription-1');
        $payment = SubscriptionPayment::where('business_id', $business->id)->firstOrFail();
        $this->assertSame('pending', $payment->status);
        $this->assertSame('free', app(SubscriptionService::class)->current($business)->plan_code);

        $event = [
            'id' => 'evt_subscription_1', 'type' => 'checkout.session.completed',
            'created' => CarbonImmutable::parse('2026-12-31T16:05:06Z')->timestamp,
            'data' => ['object' => [
                'id' => 'cs_test_subscription_1', 'payment_status' => 'paid', 'currency' => 'myr',
                'amount_total' => 2900, 'payment_intent' => 'pi_subscription_1',
                'metadata' => ['payment_type' => 'business_subscription', 'subscription_payment_id' => (string) $payment->id, 'business_id' => (string) $business->id],
            ]],
        ];
        $incorrectEvent = $event;
        $incorrectEvent['data']['object']['amount_total'] = 2800;
        $incorrectPayload = json_encode($incorrectEvent, JSON_THROW_ON_ERROR);
        $incorrectSignature = StripePaymentService::buildTestSignatureHeader($incorrectPayload, 'whsec_subscription_test');
        $this->postJson(route('webhooks.stripe'), $incorrectEvent, ['Stripe-Signature' => $incorrectSignature])->assertOk();
        $this->assertSame('free', app(SubscriptionService::class)->current($business)->plan_code);

        $payload = json_encode($event, JSON_THROW_ON_ERROR);
        $signature = StripePaymentService::buildTestSignatureHeader($payload, 'whsec_subscription_test');
        $this->postJson(route('webhooks.stripe'), $event, ['Stripe-Signature' => $signature])->assertOk();
        $this->assertSame('plus', app(SubscriptionService::class)->current($business)->plan_code);
        $this->assertSame(1, app(SubscriptionService::class)->current($business)->used_postings);
        $this->assertSame('paid', $payment->fresh()->status);
        $expectedPaidAt = CarbonImmutable::createFromTimestampUTC($event['created'])->setTimezone('Asia/Kuala_Lumpur');
        $this->assertTrue($payment->fresh()->paid_at->equalTo($expectedPaidAt));
        $this->assertTrue(app(SubscriptionService::class)->current($business)->started_at->equalTo($expectedPaidAt));
        $firstExpiry = $payment->fresh()->billing_ends_at;
        $this->postJson(route('webhooks.stripe'), $event, ['Stripe-Signature' => $signature])->assertOk();
        $this->assertSame(1, SubscriptionPayment::where('status', 'paid')->count());
        $this->assertTrue(BusinessSubscription::where('business_id', $business->id)->firstOrFail()->expires_at->equalTo($firstExpiry));

        $this->actingAs($business)->post(route('business.subscription.checkout', 'plus'))
            ->assertRedirect('https://checkout.stripe.com/c/pay/subscription-2');
        $renewal = SubscriptionPayment::query()->orderByDesc('id')->firstOrFail();
        $renewalEvent = $event;
        $renewalEvent['id'] = 'evt_subscription_2';
        $renewalEvent['data']['object']['id'] = 'cs_test_subscription_2';
        $renewalEvent['data']['object']['payment_intent'] = 'pi_subscription_2';
        $renewalEvent['data']['object']['metadata']['subscription_payment_id'] = (string) $renewal->id;
        $renewalPayload = json_encode($renewalEvent, JSON_THROW_ON_ERROR);
        $renewalSignature = StripePaymentService::buildTestSignatureHeader($renewalPayload, 'whsec_subscription_test');
        $this->postJson(route('webhooks.stripe'), $renewalEvent, ['Stripe-Signature' => $renewalSignature])->assertOk();
        $this->assertSame(2, SubscriptionPayment::where('status', 'paid')->count());
        $this->assertSame(1, app(SubscriptionService::class)->current($business)->used_postings);
        $this->assertTrue(app(SubscriptionService::class)->current($business)->expires_at->gt($firstExpiry));
    }

    public function test_success_return_verifies_stripe_session_before_activating_plan(): void
    {
        config()->set('services.stripe.secret', 'sk_test_fake');
        $business = $this->approvedBusiness();
        Http::fake([
            'https://api.stripe.com/v1/checkout/sessions' => Http::response([
                'id' => 'cs_test_success', 'url' => 'https://checkout.stripe.com/c/pay/success', 'expires_at' => time() + 1800,
            ], 200),
            'https://api.stripe.com/v1/checkout/sessions/cs_test_success' => function () use ($business) {
                $payment = SubscriptionPayment::where('business_id', $business->id)->firstOrFail();

                return Http::response([
                    'id' => 'cs_test_success', 'payment_status' => 'paid', 'currency' => 'myr', 'amount_total' => 2900,
                    'payment_intent' => 'pi_test_success',
                    'metadata' => ['subscription_payment_id' => (string) $payment->id, 'business_id' => (string) $business->id],
                ], 200);
            },
        ]);

        $this->actingAs($business)->post(route('business.subscription.checkout', 'plus'))->assertRedirect();
        $this->assertSame('free', app(SubscriptionService::class)->current($business)->plan_code);
        $this->actingAs($business)->get(route('business.subscription.success', ['session_id' => 'cs_test_success']))
            ->assertRedirect(route('business.subscription.index'));
        $this->assertSame('plus', app(SubscriptionService::class)->current($business)->plan_code);
        $this->assertDatabaseHas('subscription_payments', ['business_id' => $business->id, 'status' => 'paid']);
    }

    public function test_webhook_after_return_page_records_event_id_without_duplicate_activation_or_receipt(): void
    {
        config()->set('services.stripe.secret', 'sk_test_fake');
        config()->set('services.stripe.webhook_secret', 'whsec_subscription_test');
        $business = $this->approvedBusiness();
        Http::fake([
            'https://api.stripe.com/v1/checkout/sessions' => Http::response(['id' => 'cs_return_first', 'url' => 'https://checkout.stripe.com/c/pay/return-first', 'expires_at' => time() + 1800], 200),
            'https://api.stripe.com/v1/checkout/sessions/cs_return_first' => Http::response([
                'id' => 'cs_return_first', 'payment_status' => 'paid', 'currency' => 'myr', 'amount_total' => 2900,
                'payment_intent' => 'pi_return_first', 'payment_method_types' => ['card'],
                'metadata' => ['subscription_payment_id' => '1', 'business_id' => (string) $business->id],
            ], 200),
        ]);
        $this->actingAs($business)->post(route('business.subscription.checkout', 'plus'))->assertRedirect();
        $payment = SubscriptionPayment::firstOrFail();
        $this->actingAs($business)->get(route('business.subscription.success', ['session_id' => 'cs_return_first']))->assertRedirect();
        $this->assertNull($payment->fresh()->stripe_event_id);
        $expiry = $payment->fresh()->billing_ends_at;

        $event = ['id' => 'evt_actual_return_first', 'type' => 'checkout.session.completed', 'data' => ['object' => [
            'id' => 'cs_return_first', 'payment_status' => 'paid', 'currency' => 'myr', 'amount_total' => 2900,
            'payment_intent' => 'pi_return_first', 'payment_method_types' => ['card'],
            'metadata' => ['payment_type' => 'business_subscription', 'subscription_payment_id' => (string) $payment->id, 'business_id' => (string) $business->id],
        ]]];
        $payload = json_encode($event, JSON_THROW_ON_ERROR);
        $signature = StripePaymentService::buildTestSignatureHeader($payload, 'whsec_subscription_test');
        $this->postJson(route('webhooks.stripe'), $event, ['Stripe-Signature' => $signature])->assertOk();
        $this->postJson(route('webhooks.stripe'), $event, ['Stripe-Signature' => $signature])->assertOk();

        $this->assertSame('evt_actual_return_first', $payment->fresh()->stripe_event_id);
        $this->assertSame('card', $payment->fresh()->payment_method);
        $this->assertTrue($payment->fresh()->billing_ends_at->equalTo($expiry));
        $this->assertSame(1, SubscriptionPayment::count());
        $this->actingAs($business)->get(route('business.subscription.receipt', $payment))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString($payment->receiptNumber(), $this->get(route('business.subscription.receipt', $payment))->getContent());
        $this->actingAs($this->approvedBusiness())->get(route('business.subscription.receipt', $payment))->assertNotFound();

        $admin = Administrator::create(['name' => 'Subscription admin', 'email' => 'subscription-admin@example.test', 'password' => 'password']);
        $this->actingAs($admin, 'admin')->get(route('admin.subscriptions'))->assertOk()->assertSee('RM 29.00')->assertSee($business->business_name);
        $this->actingAs($admin, 'admin')->get(route('admin.subscriptions', ['business' => $business->business_name, 'status' => 'paid']))->assertOk();
        $this->actingAs($admin, 'admin')->get(route('admin.subscriptions.receipt', $payment))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }
}
