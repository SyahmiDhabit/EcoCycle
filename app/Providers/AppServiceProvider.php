<?php

namespace App\Providers;

use App\Models\User;
use App\Services\SubscriptionService;
use App\Services\DemoEnvironment;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Event;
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

        Event::listen(MessageSending::class, static function (MessageSending $event): ?bool {
            if (config('mail.default') !== 'resend') {
                return null;
            }

            $recipient = trim((string) config('mail.mailers.resend.test_recipient'));
            $message = $event->message;
            if ($recipient === '' || count($message->getTo()) !== 1 || $message->getCc() || $message->getBcc()
                || strcasecmp($message->getTo()[0]->getAddress(), $recipient) !== 0) {
                return false;
            }

            return null;
        });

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
