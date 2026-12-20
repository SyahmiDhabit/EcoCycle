<?php

namespace Tests\Feature;

use App\Models\Administrator;
use App\Models\Invoice;
use App\Models\Item;
use App\Models\MaterialExchange;
use App\Models\User;
use App\Services\DemoDatabase;
use App\Services\DemoEnvironment;
use Closure;
use Database\Seeders\LocalDemoSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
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
