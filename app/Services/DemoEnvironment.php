<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use LogicException;

final class DemoEnvironment
{
    public function boot(): void
    {
        if (! config('demo.enabled')) {
            return;
        }

        DemoDatabase::assertIsolated();
        config([
            'mail.default' => 'array',
            'mail.mailers' => ['array' => ['transport' => 'array']],
            'queue.default' => 'sync',
            'services.stripe.key' => null,
            'services.stripe.secret' => null,
            'services.stripe.webhook_secret' => null,
            'services.gemini.api_key' => null,
            'services.google_maps.api_key' => null,
        ]);
        Http::fake(function (): never {
            throw new LogicException('External HTTP calls are disabled in the local demo.');
        });
    }
}
