<?php

use Carbon\CarbonImmutable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_plans', function (Blueprint $table): void {
            $table->string('code', 20)->primary();
            $table->string('name', 40);
            $table->decimal('monthly_price', 10, 2);
            $table->unsignedInteger('monthly_post_limit')->nullable();
            $table->timestamps();
        });

        $now = now();
        DB::table('subscription_plans')->insert([
            ['code' => 'free', 'name' => 'Free', 'monthly_price' => 0, 'monthly_post_limit' => 5, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'plus', 'name' => 'Plus', 'monthly_price' => 29, 'monthly_post_limit' => 100, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'premium', 'name' => 'Premium', 'monthly_price' => 59, 'monthly_post_limit' => null, 'created_at' => $now, 'updated_at' => $now],
        ]);

        Schema::create('business_subscriptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('business_id')->unique()->constrained('business')->cascadeOnDelete();
            $table->string('plan_code', 20)->default('free');
            $table->timestamp('started_at');
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('cycle_starts_at');
            $table->timestamp('cycle_ends_at');
            $table->unsignedInteger('used_postings')->default(0);
            $table->timestamps();
            $table->foreign('plan_code')->references('code')->on('subscription_plans');
        });

        Schema::create('subscription_payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('business_id')->constrained('business')->cascadeOnDelete();
            $table->string('plan_code', 20);
            $table->decimal('amount', 10, 2);
            $table->string('status', 20)->default('pending');
            $table->string('stripe_checkout_session_id')->nullable()->unique();
            $table->string('stripe_payment_intent_id')->nullable()->unique();
            $table->string('stripe_event_id')->nullable()->unique();
            $table->text('checkout_url')->nullable();
            $table->timestamp('checkout_expires_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('billing_starts_at')->nullable();
            $table->timestamp('billing_ends_at')->nullable();
            $table->timestamps();
            $table->index(['business_id', 'created_at']);
            $table->foreign('plan_code')->references('code')->on('subscription_plans');
        });

        Schema::create('marketplace_publications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('business_id')->constrained('business')->cascadeOnDelete();
            $table->foreignId('item_id')->nullable()->constrained('item')->nullOnDelete();
            $table->unsignedBigInteger('original_item_id')->unique();
            $table->timestamp('published_at');
            $table->boolean('grandfathered')->default(false);
            $table->timestamps();
            $table->index(['business_id', 'published_at']);
        });

        $start = CarbonImmutable::now('Asia/Kuala_Lumpur')->startOfMonth()->utc();
        $end = $start->setTimezone('Asia/Kuala_Lumpur')->addMonth()->utc();
        DB::table('business')->where('account_status', 'approved')->orderBy('id')->chunk(500, function ($businesses) use ($start, $end, $now): void {
            $rows = [];
            foreach ($businesses as $business) {
                $rows[] = ['business_id' => $business->id, 'plan_code' => 'free', 'started_at' => $now, 'expires_at' => null, 'cycle_starts_at' => $start, 'cycle_ends_at' => $end, 'used_postings' => 0, 'created_at' => $now, 'updated_at' => $now];
            }
            DB::table('business_subscriptions')->insertOrIgnore($rows);
        });

        DB::table('item')->where('reusability', 'reusable')->whereIn('status', ['active', 'inactive', 'sold'])->orderBy('id')->chunk(500, function ($items) use ($now): void {
            $rows = [];
            foreach ($items as $item) {
                $rows[] = ['business_id' => $item->business_id, 'item_id' => $item->id, 'original_item_id' => $item->id, 'published_at' => $now, 'grandfathered' => true, 'created_at' => $now, 'updated_at' => $now];
            }
            DB::table('marketplace_publications')->insertOrIgnore($rows);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marketplace_publications');
        Schema::dropIfExists('subscription_payments');
        Schema::dropIfExists('business_subscriptions');
        Schema::dropIfExists('subscription_plans');
    }
};
