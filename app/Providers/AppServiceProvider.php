<?php

namespace App\Providers;

use App\Models\User;
use App\Services\SubscriptionService;
use App\Services\DemoEnvironment;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(DemoEnvironment $demoEnvironment): void
    {
        $demoEnvironment->boot();

        User::created(function (User $business): void {
            app(SubscriptionService::class)->ensureFreePlan($business);
        });

        User::updated(function (User $business): void {
            if ($business->wasChanged('account_status') && $business->account_status === 'approved') {
                app(SubscriptionService::class)->ensureFreePlan($business);
            }
        });
    }
}
