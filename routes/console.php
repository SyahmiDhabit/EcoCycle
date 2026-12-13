<?php

use App\Models\BusinessSubscription;
use App\Services\MalaysiaTimeFormatter;
use App\Services\SubscriptionService;
use Carbon\CarbonImmutable;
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
        ->where('expires_at', '<=', CarbonImmutable::now(MalaysiaTimeFormatter::TIMEZONE))
        ->chunkById(100, function ($subscriptions): void {
            foreach ($subscriptions as $subscription) {
                if ($subscription->business) {
                    app(SubscriptionService::class)->current($subscription->business);
                }
            }
        });
})->hourly()->timezone(MalaysiaTimeFormatter::TIMEZONE)->name('expire-business-subscriptions');
