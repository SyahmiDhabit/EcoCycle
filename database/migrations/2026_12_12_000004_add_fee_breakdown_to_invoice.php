<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoice', function (Blueprint $table): void {
            $table->decimal('material_subtotal', 10, 2)->nullable();
            $table->decimal('platform_fee_rate', 5, 2)->nullable();
            $table->decimal('platform_fee_amount', 10, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('invoice', function (Blueprint $table): void {
            $table->dropColumn(['material_subtotal', 'platform_fee_rate', 'platform_fee_amount']);
        });
    }
};
