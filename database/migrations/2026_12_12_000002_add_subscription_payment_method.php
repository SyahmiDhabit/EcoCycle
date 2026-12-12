<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscription_payments', function (Blueprint $table): void {
            $table->string('payment_method', 60)->nullable();
            $table->string('receipt_number', 32)->nullable()->unique();
        });

        DB::table('subscription_payments')->where('status', 'paid')->orderBy('id')->chunkById(100, function ($payments): void {
            foreach ($payments as $payment) {
                $year = substr((string) ($payment->paid_at ?? $payment->created_at), 0, 4);
                DB::table('subscription_payments')->where('id', $payment->id)->update([
                    'receipt_number' => sprintf('ECS-%s-%06d', $year, $payment->id),
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('subscription_payments', function (Blueprint $table): void {
            $table->dropColumn('payment_method');
            $table->dropColumn('receipt_number');
        });
    }
};
