<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const LOCAL_COLUMNS = [
        'admin_notification' => ['read_at', 'created_at', 'updated_at'],
        'administrator' => ['created_at', 'updated_at'],
        'business' => ['created_at', 'updated_at', 'terms_accepted_at', 'reviewed_at'],
        'business_notification' => ['read_at', 'created_at', 'updated_at'],
        'invoice' => ['issued_at', 'created_at', 'updated_at'],
        'item' => ['created_at', 'updated_at'],
        'item_transaction' => ['created_at', 'updated_at'],
        'marketplace_publications' => ['created_at', 'updated_at'],
        'marketplace_review' => ['created_at', 'updated_at'],
        'material_exchange' => ['completed_at', 'created_at', 'updated_at', 'payment_requested_at', 'paid_at', 'borrowed_returned_at'],
        'password_reset_token' => ['created_at'],
        'payment' => ['paid_at', 'created_at', 'updated_at'],
        'subscription_payments' => ['created_at', 'updated_at'],
        'subscription_plans' => ['created_at', 'updated_at'],
        'waste_record' => ['created_at', 'updated_at'],
    ];

    private const UTC_COLUMNS = [
        'business_subscriptions' => ['started_at', 'expires_at', 'cycle_starts_at', 'cycle_ends_at', 'created_at'],
        'order_status_history' => ['created_at'],
        'subscription_payments' => ['checkout_expires_at', 'paid_at', 'billing_starts_at', 'billing_ends_at'],
    ];

    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        $this->convertColumn(
            'business_subscriptions',
            'updated_at',
            'CASE WHEN "updated_at" = "created_at" THEN "updated_at" AT TIME ZONE \'UTC\' ELSE "updated_at" AT TIME ZONE \'Asia/Kuala_Lumpur\' END'
        );

        $this->convertColumns(self::LOCAL_COLUMNS, 'Asia/Kuala_Lumpur');
        $this->convertColumns(self::UTC_COLUMNS, 'UTC');

        $this->convertColumn(
            'marketplace_publications',
            'published_at',
            'CASE WHEN "grandfathered" THEN "published_at" AT TIME ZONE \'Asia/Kuala_Lumpur\' ELSE "published_at" AT TIME ZONE \'UTC\' END'
        );
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        $this->restoreColumn(
            'business_subscriptions',
            'updated_at',
            'CASE WHEN "updated_at" = "created_at" THEN "updated_at" AT TIME ZONE \'UTC\' ELSE "updated_at" AT TIME ZONE \'Asia/Kuala_Lumpur\' END'
        );
        $this->restoreColumn(
            'marketplace_publications',
            'published_at',
            'CASE WHEN "grandfathered" THEN "published_at" AT TIME ZONE \'Asia/Kuala_Lumpur\' ELSE "published_at" AT TIME ZONE \'UTC\' END'
        );

        $this->restoreColumns(self::LOCAL_COLUMNS, 'Asia/Kuala_Lumpur');
        $this->restoreColumns(self::UTC_COLUMNS, 'UTC');
    }

    /** @param array<string, list<string>> $columnsByTable */
    private function convertColumns(array $columnsByTable, string $timezone): void
    {
        foreach ($columnsByTable as $table => $columns) {
            foreach ($columns as $column) {
                $this->convertColumn($table, $column, sprintf('"%s" AT TIME ZONE \'%s\'', $column, $timezone));
            }
        }
    }

    /** @param array<string, list<string>> $columnsByTable */
    private function restoreColumns(array $columnsByTable, string $timezone): void
    {
        foreach ($columnsByTable as $table => $columns) {
            foreach ($columns as $column) {
                $this->restoreColumn($table, $column, sprintf('"%s" AT TIME ZONE \'%s\'', $column, $timezone));
            }
        }
    }

    private function convertColumn(string $table, string $column, string $expression): void
    {
        if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
            return;
        }

        $dataType = DB::table('information_schema.columns')
            ->where('table_schema', 'public')
            ->where('table_name', $table)
            ->where('column_name', $column)
            ->value('data_type');

        if ($dataType !== 'timestamp without time zone') {
            return;
        }

        $default = DB::table('information_schema.columns')
            ->where('table_schema', 'public')
            ->where('table_name', $table)
            ->where('column_name', $column)
            ->value('column_default');

        $qualifiedTable = sprintf('"public"."%s"', $table);
        $quotedColumn = sprintf('"%s"', $column);

        if ($default !== null) {
            DB::statement("ALTER TABLE {$qualifiedTable} ALTER COLUMN {$quotedColumn} DROP DEFAULT");
        }

        DB::statement("ALTER TABLE {$qualifiedTable} ALTER COLUMN {$quotedColumn} TYPE timestamp with time zone USING {$expression}");

        if ($default !== null) {
            DB::statement("ALTER TABLE {$qualifiedTable} ALTER COLUMN {$quotedColumn} SET DEFAULT CURRENT_TIMESTAMP");
        }
    }

    private function restoreColumn(string $table, string $column, string $expression): void
    {
        if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
            return;
        }

        $dataType = DB::table('information_schema.columns')
            ->where('table_schema', 'public')
            ->where('table_name', $table)
            ->where('column_name', $column)
            ->value('data_type');

        if ($dataType !== 'timestamp with time zone') {
            return;
        }

        $default = DB::table('information_schema.columns')
            ->where('table_schema', 'public')
            ->where('table_name', $table)
            ->where('column_name', $column)
            ->value('column_default');

        $qualifiedTable = sprintf('"public"."%s"', $table);
        $quotedColumn = sprintf('"%s"', $column);

        if ($default !== null) {
            DB::statement("ALTER TABLE {$qualifiedTable} ALTER COLUMN {$quotedColumn} DROP DEFAULT");
        }

        DB::statement("ALTER TABLE {$qualifiedTable} ALTER COLUMN {$quotedColumn} TYPE timestamp without time zone USING {$expression}");

        if ($default !== null) {
            DB::statement("ALTER TABLE {$qualifiedTable} ALTER COLUMN {$quotedColumn} SET DEFAULT CURRENT_TIMESTAMP");
        }
    }
};
