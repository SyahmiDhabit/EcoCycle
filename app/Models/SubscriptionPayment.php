<?php

namespace App\Models;

use App\Services\MalaysiaTimeFormatter;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['business_id', 'plan_code', 'amount', 'status', 'stripe_checkout_session_id', 'stripe_payment_intent_id', 'stripe_event_id', 'payment_method', 'receipt_number', 'checkout_url', 'checkout_expires_at', 'paid_at', 'billing_starts_at', 'billing_ends_at'])]
class SubscriptionPayment extends Model
{
    public function receiptNumber(): string
    {
        $receiptDate = $this->paid_at ?? $this->created_at;
        $year = $receiptDate === null
            ? now(MalaysiaTimeFormatter::TIMEZONE)->format('Y')
            : CarbonImmutable::instance($receiptDate)->setTimezone(MalaysiaTimeFormatter::TIMEZONE)->format('Y');

        return $this->receipt_number ?: sprintf('ECS-%s-%06d', $year, $this->id);
    }

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'checkout_expires_at' => 'datetime',
            'paid_at' => 'datetime',
            'billing_starts_at' => 'datetime',
            'billing_ends_at' => 'datetime',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(User::class, 'business_id');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'plan_code', 'code');
    }
}
