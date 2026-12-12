<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscription_plans', function (Blueprint $table): void {
            $table->decimal('transaction_fee_rate', 5, 2)->default(0);
        });

        DB::table('subscription_plans')->where('code', 'free')->update(['transaction_fee_rate' => 3]);
        DB::table('subscription_plans')->where('code', 'plus')->update(['transaction_fee_rate' => 1.5]);
        DB::table('subscription_plans')->where('code', 'premium')->update(['transaction_fee_rate' => 0]);

        Schema::table('payment', function (Blueprint $table): void {
            $table->decimal('material_subtotal', 10, 2)->nullable();
            $table->decimal('platform_fee_rate', 5, 2)->nullable();
            $table->decimal('platform_fee_amount', 10, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('payment', function (Blueprint $table): void {
            $table->dropColumn(['material_subtotal', 'platform_fee_rate', 'platform_fee_amount']);
        });
        Schema::table('subscription_plans', function (Blueprint $table): void {
            $table->dropColumn('transaction_fee_rate');
        });
    }
};
