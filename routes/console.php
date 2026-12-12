<?php

use App\Models\BusinessSubscription;
use App\Services\SubscriptionService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(function (): void {
    BusinessSubscription::query()
        ->with('business')
        ->where('plan_code', '!=', 'free')
        ->where('expires_at', '<=', now('UTC'))
        ->chunkById(100, function ($subscriptions): void {
            foreach ($subscriptions as $subscription) {
                if ($subscription->business) {
                    app(SubscriptionService::class)->current($subscription->business);
                }
            }
        });
})->hourly()->name('expire-business-subscriptions');
