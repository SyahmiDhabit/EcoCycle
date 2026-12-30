<?php

namespace Tests\Feature;

use App\Models\Administrator;
use App\Models\BusinessNotification;
use App\Models\Invoice;
use App\Models\Item;
use App\Models\MaterialExchange;
use App\Models\User;
use App\Services\DemoDatabase;
use App\Services\DemoEnvironment;
use App\Services\DemoPaymentService;
use Closure;
use Database\Seeders\LocalDemoSeeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LocalDemoTest extends TestCase
{
    /** @return array<string, array{string, bool, string}> */
    public static function unsafeEnvironments(): array
    {
        return [
            'production' => ['production', true, 'sqlite'],
            'disabled demo' => ['demo', false, 'sqlite'],
            'non SQLite' => ['demo', true, 'pgsql'],
            'ordinary local database' => ['local', true, 'sqlite'],
        ];
    }

    #[DataProvider('unsafeEnvironments')]
    public function test_demo_seeding_refuses_unsafe_environment_before_database_writes(string $environment, bool $enabled, string $connection): void
    {
        $this->app->instance('env', $environment);
        config(['demo.enabled' => $enabled, 'database.default' => $connection]);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('dedicated local SQLite');
        (new LocalDemoSeeder)->run();
    }

    public function test_demo_is_idempotent_and_supports_admin_and_business_workflows(): void
    {
        $this->freezeTime();
        $this->withDemoDatabase(function (): void {
            $this->seed(LocalDemoSeeder::class);
            $this->seed(LocalDemoSeeder::class);

            $this->assertDatabaseCount('business', 8);
            $this->assertDatabaseCount('item', 30);
            $this->assertDatabaseCount('material_exchange', 36);
            $this->assertDatabaseCount('waste_record', 30);
            $this->assertDatabaseMissing('payment', ['stripe_checkout_session_id' => 'cs_live_demo']);
            $this->assertSame(0, DB::table('payment')->whereNotNull('stripe_checkout_session_id')->count());
            $this->assertSame([], DB::select('PRAGMA foreign_key_check'));

            $this->postDemo(route('login.store'), ['identifier' => 'admin@ecocycle.test', 'password' => 'DemoTestPassword!'])
                ->assertRedirect(route('admin.dashboard'));
            $this->assertAuthenticatedAs(Administrator::where('email', 'admin@ecocycle.test')->firstOrFail(), 'admin');
            foreach (['admin.dashboard', 'admin.inventory', 'admin.reviews', 'admin.reports', 'admin.subscriptions', 'admin.settings'] as $route) {
                $this->get(route($route))->assertOk()->assertSee('/css/admin/workspace-theme.css')->assertSee('LOCAL DEMO');
            }
            $this->get(route('admin.reports', ['period' => 'week']))->assertOk()->assertSee('DEMO');
            $seller = User::where('email', 'seller@ecocycle.test')->firstOrFail();
            $this->get(route('admin.inventory.show', $seller))->assertOk();
            $this->get(route('admin.reviews.show', $seller))->assertOk();
            $this->postDemo(route('logout'))->assertRedirect();
            Auth::shouldUse('web');

            $this->postDemo(route('login.store'), ['identifier' => 'buyer@ecocycle.test', 'password' => 'DemoTestPassword!'])
                ->assertRedirect(route('business.dashboard'));
            $buyer = User::where('email', 'buyer@ecocycle.test')->firstOrFail();
            $this->assertAuthenticatedAs($buyer);
            foreach (['business.dashboard', 'business.inventory', 'business.marketplace', 'business.orders.index', 'business.invoices.index', 'business.reports'] as $route) {
                $this->get(route($route))->assertOk()->assertSee('LOCAL DEMO');
            }
            $invoice = Invoice::where('buyer_business_id', $buyer->id)->firstOrFail();
            $this->get(route('business.invoices.show', $invoice))->assertOk()->assertSee('DEMO-SIMULATED');
            $this->get(route('business.invoices.pdf', $invoice))->assertOk()->assertHeader('Content-Type', 'application/pdf');

            $freeItem = Item::where('listing_type', 'free')->where('business_id', '!=', $buyer->id)->firstOrFail();
            $this->postDemo(route('business.marketplace.exchange', $freeItem), ['quantity' => 1])->assertRedirect();
            $newOrder = MaterialExchange::where('item_id', $freeItem->id)->where('requester_business_id', $buyer->id)->latest('id')->firstOrFail();
            $this->assertSame('free', $newOrder->payment_status);
            $this->assertNotNull($newOrder->invoice);
            $this->get(route('business.orders.show', $newOrder))->assertOk();
            $this->get(route('business.invoices.show', $newOrder->invoice))->assertOk();
            $this->seed(LocalDemoSeeder::class);
            $this->assertModelExists($newOrder);
            $this->assertDatabaseCount('material_exchange', 37);
        });
    }

    public function test_demo_keeps_mail_local_and_blocks_external_http(): void
    {
        $this->withDemoDatabase(function (): void {
            Mail::raw('Local demo notification', function ($message): void {
                $message->to('nobody@example.test')->subject('Demo only');
            });
            $this->assertCount(1, Mail::mailer()->getSymfonyTransport()->messages());

            $this->expectException(LogicException::class);
            $this->expectExceptionMessage('External HTTP calls are disabled');
            Http::post('https://api.stripe.com/v1/checkout/sessions');
        });
    }

    public function test_demo_checkout_simulates_payment_and_fulfills_the_order_once_without_stripe(): void
    {
        $this->freezeTime();
        $this->withDemoDatabase(function (): void {
            $this->seed(LocalDemoSeeder::class);
            $buyer = User::where('email', 'buyer@ecocycle.test')->firstOrFail();
            $this->actingAs($buyer);
            $order = $this->createDemoCheckoutOrder($buyer);
            $snapshot = $order->payment->only(['amount', 'material_subtotal', 'platform_fee_rate', 'platform_fee_amount']);
            $checkout = route('business.payments.stripe.checkout', $order);

            $this->get(route('business.orders.checkout', $order))->assertOk()->assertSee('Simulate payment (Local Demo)');
            $response = $this->postDemo($checkout, ['amount' => '0.01', 'payment_status' => 'paid']);

            $order->refresh()->load(['payment', 'invoice', 'item']);
            $response->assertRedirect(route('business.invoices.show', $order->invoice))
                ->assertSessionHas('status', 'LOCAL DEMO: Payment simulated. No Stripe charge was made. Your Demo receipt is ready.');
            $this->assertSame('paid', $order->payment_status);
            $this->assertSame('confirmed', $order->delivery_status);
            $this->assertSame('paid', $order->payment->status);
            $this->assertSame('12.88', $order->payment->amount);
            $this->assertSame($snapshot, $order->payment->only(array_keys($snapshot)));
            $this->assertNull($order->payment->stripe_checkout_session_id);
            $this->assertNull($order->payment->stripe_payment_intent_id);
            $this->assertSame(9.0, (float) $order->item->quantity);
            $this->assertStringStartsWith('DEMO-SIMULATED-', $order->invoice->payment_reference);
            $this->get(route('business.invoices.show', $order->invoice))->assertOk()->assertSee('DEMO-SIMULATED');
            $pdf = $this->get(route('business.invoices.pdf', $order->invoice))->assertOk()->assertHeader('Content-Type', 'application/pdf');
            $this->assertStringContainsString('DEMO-SIMULATED', $pdf->getContent());

            $invoiceId = $order->invoice->id;
            $this->postDemo($checkout)->assertRedirect(route('business.invoices.show', $invoiceId));
            $this->assertSame($invoiceId, $this->app->make(DemoPaymentService::class)->simulate($order, $buyer)->id);
            $order->refresh();
            $this->assertSame($invoiceId, $order->invoice->id);
            $this->assertSame(1, $order->payments()->count());
            $this->assertSame(1, $order->statusHistory()->where('status', 'confirmed')->count());
            $this->assertSame(9.0, (float) $order->item->quantity);
            $this->assertSame(1, DB::table('item_transaction')->where('notes', 'like', 'DEMO-SIMULATED-ORDER-'.$order->id.'%')->count());
            $this->assertSame(2, BusinessNotification::where('title', 'LOCAL DEMO: Payment simulated')->count());
            Http::assertNothingSent();
            $this->assertCount(0, Mail::mailer()->getSymfonyTransport()->messages());
        });
    }

    public function test_demo_checkout_retains_the_current_minimum_and_does_not_mutate_rejected_orders(): void
    {
        $this->withDemoDatabase(function (): void {
            $this->seed(LocalDemoSeeder::class);
            $buyer = User::where('email', 'buyer@ecocycle.test')->firstOrFail();
            $this->actingAs($buyer);
            $order = $this->createDemoCheckoutOrder($buyer, 1.80);

            $this->from(route('business.orders.checkout', $order))
                ->postDemo(route('business.payments.stripe.checkout', $order))
                ->assertSessionHasErrors(['payment' => 'Stripe MYR payments require a minimum total amount of RM 2.00.']);

            $this->assertSame('pending', $order->refresh()->payment_status);
            $this->assertSame('pending', $order->payment->status);
            $this->assertNull($order->invoice);
            $this->assertSame(10.0, (float) $order->item->quantity);
            Http::assertNothingSent();
        });
    }

    public function test_demo_checkout_denies_another_business_before_payment_or_stock_changes(): void
    {
        $this->withDemoDatabase(function (): void {
            $this->seed(LocalDemoSeeder::class);
            $buyer = User::where('email', 'buyer@ecocycle.test')->firstOrFail();
            $this->actingAs($buyer);
            $order = $this->createDemoCheckoutOrder($buyer);
            $this->actingAs(User::where('email', 'seller@ecocycle.test')->firstOrFail());

            $this->postDemo(route('business.payments.stripe.checkout', $order))->assertForbidden();

            $this->assertSame('pending', $order->refresh()->payment_status);
            $this->assertNull($order->invoice);
            $this->assertSame(10.0, (float) $order->item->quantity);
            Http::assertNothingSent();
        });
    }

    /** @return array<string, array{string}> */
    public static function ineligibleDemoOrders(): array
    {
        return ['out of stock' => ['stock'], 'refunded' => ['refunded'], 'Free is not a paid purchase' => ['free'], 'cancelled' => ['cancelled']];
    }

    #[DataProvider('ineligibleDemoOrders')]
    public function test_demo_checkout_rejects_ineligible_orders_without_partial_fulfillment(string $condition): void
    {
        $this->withDemoDatabase(function () use ($condition): void {
            $this->seed(LocalDemoSeeder::class);
            $buyer = User::where('email', 'buyer@ecocycle.test')->firstOrFail();
            $this->actingAs($buyer);
            $order = $this->createDemoCheckoutOrder($buyer);
            match ($condition) {
                'stock' => $order->item->update(['quantity' => 0]),
                'refunded' => $order->update(['payment_status' => 'refunded']),
                'free' => $order->update(['listing_type' => 'free']),
                'cancelled' => $order->update(['status' => 'cancelled']),
            };

            $this->postDemo(route('business.payments.stripe.checkout', $order))->assertSessionHasErrors('payment');

            $this->assertSame('pending', $order->payment->refresh()->status);
            $this->assertNull($order->refresh()->invoice);
            $this->assertSame(0, $order->statusHistory()->where('status', 'confirmed')->count());
            Http::assertNothingSent();
        });
    }

    #[DataProvider('unsafeEnvironments')]
    public function test_demo_payment_refuses_unsafe_environments_before_database_writes(string $environment, bool $enabled, string $connection): void
    {
        $this->app->instance('env', $environment);
        config(['demo.enabled' => $enabled, 'database.default' => $connection]);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('dedicated local SQLite');
        $this->app->make(DemoPaymentService::class)->simulate(new MaterialExchange, new User);
    }

    public function test_demo_payment_refuses_a_database_other_than_the_isolated_demo_file(): void
    {
        $this->app->instance('env', 'demo');
        config(['demo.enabled' => true, 'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:', 'database.connections.sqlite.url' => null]);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('dedicated local SQLite');
        $this->app->make(DemoPaymentService::class)->simulate(new MaterialExchange, new User);
    }

    public function test_demo_payment_can_create_a_missing_payment_record_without_a_stripe_session(): void
    {
        $this->withDemoDatabase(function (): void {
            $this->seed(LocalDemoSeeder::class);
            $buyer = User::where('email', 'buyer@ecocycle.test')->firstOrFail();
            $this->actingAs($buyer);
            $order = $this->createDemoCheckoutOrder($buyer);
            $order->payment->delete();

            $this->postDemo(route('business.payments.stripe.checkout', $order))->assertRedirect();

            $order->refresh()->load(['payment', 'invoice', 'item']);
            $this->assertSame('paid', $order->payment_status);
            $this->assertSame('12.88', $order->payment->amount);
            $this->assertNull($order->payment->stripe_checkout_session_id);
            $this->assertSame(1, $order->payments()->count());
            $this->assertSame(9.0, (float) $order->item->quantity);
            $this->assertStringStartsWith('DEMO-SIMULATED-', $order->invoice->payment_reference);
            Http::assertNothingSent();
        });
    }

    private function createDemoCheckoutOrder(User $buyer, float $price = 12.50): MaterialExchange
    {
        $seller = User::where('email', 'timber@ecocycle.test')->firstOrFail();
        $item = Item::create(['business_id' => $seller->id, 'name' => 'DEMO Checkout Test Material',
            'category' => 'Wood', 'quantity' => 10, 'unit' => 'kg', 'price' => $price,
            'status' => 'active', 'listing_type' => 'buy', 'reusability' => 'reusable', 'is_free' => false]);
        $this->postDemo(route('business.marketplace.exchange', $item), ['quantity' => 1])->assertRedirect();

        return MaterialExchange::query()->where('item_id', $item->id)->where('requester_business_id', $buyer->id)
            ->firstOrFail()->load(['payment', 'item']);
    }

    /** @param array<string, mixed> $data */
    private function postDemo(string $url, array $data = []): TestResponse
    {
        return $this->withSession(['_token' => 'demo-test-csrf-token'])
            ->post($url, ['_token' => 'demo-test-csrf-token', ...$data]);
    }

    private function withDemoDatabase(Closure $callback): void
    {
        $storagePath = $this->app->storagePath();
        $environment = $this->app->environment();
        $databaseConfig = config('database');
        $temporaryStorage = $storagePath.'/framework/testing/local-demo-'.bin2hex(random_bytes(5));
        $directory = $temporaryStorage.'/app/private/demo';
        mkdir($directory, 0700, true);
        $file = $directory.'/ecocycle-demo.sqlite';
        touch($file);
        $this->app->useStoragePath($temporaryStorage);
        $this->app->instance('env', 'demo');
        config([
            'demo.enabled' => true, 'demo.password' => 'DemoTestPassword!',
            'database.default' => 'sqlite', 'database.connections.sqlite.database' => $file,
            'database.connections.sqlite.url' => null,
        ]);
        DB::purge();

        try {
            DemoDatabase::assertIsolated();
            $this->artisan('migrate', ['--database' => 'sqlite'])->assertSuccessful();
            $this->app->make(DemoEnvironment::class)->boot();
            $callback();
        } finally {
            DB::disconnect('sqlite');
            $this->app->useStoragePath($storagePath);
            $this->app->instance('env', $environment);
            config(['database' => $databaseConfig]);
            DB::purge();
        }
    }
}
