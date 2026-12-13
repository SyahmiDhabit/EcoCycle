<?php

namespace App\Services;

use App\Models\BusinessSubscription;
use App\Models\InventoryItem;
use App\Models\Item;
use App\Models\MarketplaceListing;
use App\Models\MarketplacePublication;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubscriptionService
{
    public function ensureFreePlan(User $business): void
    {
        if ($business->account_status !== 'approved') {
            return;
        }

        [$start, $end] = $this->freeCycle();
        DB::table('business_subscriptions')->insertOrIgnore([
            'business_id' => $business->id,
            'plan_code' => 'free',
            'started_at' => now(),
            'expires_at' => null,
            'cycle_starts_at' => $start,
            'cycle_ends_at' => $end,
            'used_postings' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function current(User $business): BusinessSubscription
    {
        return DB::transaction(function () use ($business): BusinessSubscription {
            $subscription = $this->lockedCurrent($business);

            return $subscription->load('plan');
        });
    }

    public function assertCanPublish(User $business, ?int $itemId = null): void
    {
        if ($itemId !== null && MarketplacePublication::query()->where('original_item_id', $itemId)->exists()) {
            return;
        }

        $subscription = $this->current($business);
        $limit = $subscription->plan->monthly_post_limit;
        if ($limit !== null && $subscription->used_postings >= $limit) {
            throw ValidationException::withMessages([
                'posting_limit' => "You have used all {$limit} marketplace postings for this cycle. Upgrade your subscription to publish another material.",
            ]);
        }
    }

    public function recordPublication(Item|InventoryItem|MarketplaceListing $item): void
    {
        if ($item->getRawOriginal('status') !== 'active' || $item->reusability !== 'reusable' || (float) $item->quantity <= 0) {
            return;
        }

        DB::transaction(function () use ($item): void {
            $business = User::findOrFail($item->business_id);
            $subscription = $this->lockedCurrent($business);

            if (MarketplacePublication::query()->where('original_item_id', $item->id)->exists()) {
                return;
            }

            $limit = $subscription->plan->monthly_post_limit;
            if ($limit !== null && $subscription->used_postings >= $limit) {
                throw ValidationException::withMessages([
                    'posting_limit' => "You have used all {$limit} marketplace postings for this cycle. Upgrade your subscription to publish another material.",
                ]);
            }

            MarketplacePublication::create([
                'business_id' => $business->id,
                'item_id' => $item->id,
                'original_item_id' => $item->id,
                'published_at' => now(),
                'grandfathered' => false,
            ]);
            $subscription->increment('used_postings');
        });
    }

    public function activatePaidPlan(User $business, SubscriptionPlan $plan, ?DateTimeInterface $activatedAt = null): BusinessSubscription
    {
        if ($plan->code === 'free' || $business->account_status !== 'approved') {
            throw new \InvalidArgumentException('Only approved businesses can activate a paid plan.');
        }

        return DB::transaction(function () use ($business, $plan, $activatedAt): BusinessSubscription {
            $subscription = $this->lockedCurrent($business);
            $now = CarbonImmutable::instance($activatedAt ?? CarbonImmutable::now(MalaysiaTimeFormatter::TIMEZONE))
                ->setTimezone(MalaysiaTimeFormatter::TIMEZONE);

            if ($subscription->plan_code === $plan->code && $subscription->expires_at?->isFuture()) {
                $subscription->expires_at = CarbonImmutable::instance($subscription->expires_at)->addMonthNoOverflow();
            } else {
                $subscription->plan_code = $plan->code;
                $subscription->started_at = $now;
                $subscription->expires_at = $now->addMonthNoOverflow();
                $subscription->cycle_starts_at = $now;
                $subscription->cycle_ends_at = $now->addMonthNoOverflow();
            }

            $subscription->save();

            return $subscription->load('plan');
        });
    }

    private function lockedCurrent(User $business): BusinessSubscription
    {
        $this->ensureFreePlan($business);
        $subscription = BusinessSubscription::query()->with('plan')->where('business_id', $business->id)->lockForUpdate()->firstOrFail();
        $now = CarbonImmutable::now(MalaysiaTimeFormatter::TIMEZONE);

        if ($subscription->plan_code !== 'free' && $subscription->expires_at !== null && $subscription->expires_at->lte($now)) {
            [$start, $end] = $this->freeCycle();
            $subscription->update([
                'plan_code' => 'free',
                'started_at' => $now,
                'expires_at' => null,
                'cycle_starts_at' => $start,
                'cycle_ends_at' => $end,
                'used_postings' => $this->countPublications($business->id, $start, $end),
            ]);
            $subscription->load('plan');
        } elseif ($subscription->plan_code === 'free') {
            [$start, $end] = $this->freeCycle();
            if (! $subscription->cycle_starts_at->equalTo($start) || ! $subscription->cycle_ends_at->equalTo($end)) {
                $subscription->update([
                    'cycle_starts_at' => $start,
                    'cycle_ends_at' => $end,
                    'used_postings' => $this->countPublications($business->id, $start, $end),
                ]);
            }
        } elseif ($subscription->cycle_ends_at->lte($now)) {
            $start = CarbonImmutable::instance($subscription->cycle_ends_at);
            $end = $start->addMonthNoOverflow();
            while ($end->lte($now)) {
                $start = $end;
                $end = $start->addMonthNoOverflow();
            }
            $subscription->update([
                'cycle_starts_at' => $start,
                'cycle_ends_at' => $end,
                'used_postings' => $this->countPublications($business->id, $start, $end),
            ]);
        }

        return $subscription;
    }

    /** @return array{CarbonImmutable, CarbonImmutable} */
    private function freeCycle(): array
    {
        $start = CarbonImmutable::now(MalaysiaTimeFormatter::TIMEZONE)->startOfMonth();

        return [$start, $start->addMonth()];
    }

    private function countPublications(int $businessId, CarbonImmutable $start, CarbonImmutable $end): int
    {
        return MarketplacePublication::query()
            ->where('business_id', $businessId)
            ->where('grandfathered', false)
            ->where('published_at', '>=', $start)
            ->where('published_at', '<', $end)
            ->count();
    }
}
