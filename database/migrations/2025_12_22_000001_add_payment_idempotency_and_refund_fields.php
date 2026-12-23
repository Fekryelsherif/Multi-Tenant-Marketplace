<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Payment hardening schema:
 *  - stripe_events: webhook idempotency (unique Stripe event id);
 *  - payments.currency (EGP) + refund tracking;
 *  - orders.payment_data / refund state machine columns (the code already
 *    wrote payment_data, refund_request_data and refunded_at, but the
 *    columns never existed, so the values were silently dropped);
 *  - offline_payments.requested_by / amount / currency / admin_data /
 *    paid_at (likewise written by the code but never persisted).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('stripe_events')) {
            Schema::create('stripe_events', function (Blueprint $table) {
                $table->id();
                $table->string('event_id')->unique();
                $table->string('type')->index();
                $table->string('payment_intent_id')->nullable()->index();
                $table->string('status')->default('processed');
                $table->json('payload')->nullable();
                $table->timestamp('processed_at')->nullable();
                $table->timestamps();
            });
        }

        $this->addColumnIfMissing('payments', 'currency', fn (Blueprint $table) => $table->string('currency', 3)->default('EGP'));
        $this->addColumnIfMissing('payments', 'stripe_refund_id', fn (Blueprint $table) => $table->string('stripe_refund_id')->nullable());
        $this->addColumnIfMissing('payments', 'refunded_at', fn (Blueprint $table) => $table->timestamp('refunded_at')->nullable());

        $this->addColumnIfMissing('orders', 'payment_data', fn (Blueprint $table) => $table->json('payment_data')->nullable());
        $this->addColumnIfMissing('orders', 'refund_status', fn (Blueprint $table) => $table->string('refund_status')->default('none')->index());
        $this->addColumnIfMissing('orders', 'refund_request_data', fn (Blueprint $table) => $table->json('refund_request_data')->nullable());
        $this->addColumnIfMissing('orders', 'refund_amount', fn (Blueprint $table) => $table->decimal('refund_amount', 12, 2)->nullable());
        $this->addColumnIfMissing('orders', 'refund_currency', fn (Blueprint $table) => $table->string('refund_currency', 3)->default('EGP'));
        $this->addColumnIfMissing('orders', 'stripe_refund_id', fn (Blueprint $table) => $table->string('stripe_refund_id')->nullable());
        $this->addColumnIfMissing('orders', 'refunded_at', fn (Blueprint $table) => $table->timestamp('refunded_at')->nullable());

        $this->addColumnIfMissing('offline_payments', 'requested_by', fn (Blueprint $table) => $table->unsignedBigInteger('requested_by')->nullable()->index());
        $this->addColumnIfMissing('offline_payments', 'amount', fn (Blueprint $table) => $table->decimal('amount', 12, 2)->nullable());
        $this->addColumnIfMissing('offline_payments', 'currency', fn (Blueprint $table) => $table->string('currency', 3)->default('EGP'));
        $this->addColumnIfMissing('offline_payments', 'admin_data', fn (Blueprint $table) => $table->json('admin_data')->nullable());
        $this->addColumnIfMissing('offline_payments', 'paid_at', fn (Blueprint $table) => $table->timestamp('paid_at')->nullable());

        // The status enums must allow the values the payment flow writes.
        // MySQL got them from later ALTERs; SQLite kept the original CHECK
        // constraints (orders.payment_status: unpaid/paid only,
        // offline_payments.status: no "paid"), which made refund and
        // offline mark-paid fail outright on SQLite.
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE orders MODIFY payment_status ENUM('unpaid','pending','paid','refunded','failed') NOT NULL DEFAULT 'unpaid'");
            DB::statement("ALTER TABLE offline_payments MODIFY status ENUM('pending','paid','rejected','approved','cancelled','refunded') NOT NULL DEFAULT 'pending'");
        } elseif (DB::getDriverName() === 'sqlite') {
            $this->expandSqliteEnumCheck('orders', 'payment_status', ['unpaid', 'pending', 'paid', 'refunded', 'failed']);
            $this->expandSqliteEnumCheck('offline_payments', 'status', ['pending', 'paid', 'rejected', 'approved', 'cancelled', 'refunded']);
        }
    }

    /**
     * Add one column per ALTER statement. TiDB is stricter than MySQL
     * about multi-specification ALTERs, and separate statements also make
     * a partially applied migration safe to re-run.
     */
    private function addColumnIfMissing(string $table, string $column, callable $definition): void
    {
        if (! Schema::hasColumn($table, $column)) {
            Schema::table($table, $definition);
        }
    }

    /**
     * SQLite cannot alter a CHECK constraint in place, so rebuild the
     * table with an expanded enum check, preserving columns, data and
     * indexes. Foreign keys are disabled during the swap; other tables
     * reference this table by name, which is restored by the rename.
     */
    private function expandSqliteEnumCheck(string $table, string $column, array $values): void
    {
        $row = DB::selectOne(
            "SELECT sql FROM sqlite_master WHERE type = 'table' AND name = ?",
            [$table]
        );

        if (! $row || ! $row->sql) {
            return;
        }

        $quoted = implode(', ', array_map(fn ($value) => "'{$value}'", $values));
        $pattern = '/("'.preg_quote($column, '/').'"\s+varchar\s+check\s*\("'.preg_quote($column, '/').'"\s+in\s*\()[^)]*(\))/i';

        if (! preg_match($pattern, $row->sql)) {
            return;
        }

        $newTable = $table.'__payment_hardening';
        $createSql = preg_replace(
            '/CREATE TABLE "'.preg_quote($table, '/').'"/i',
            'CREATE TABLE "'.$newTable.'"',
            preg_replace($pattern, '${1}'.$quoted.'${2}', $row->sql),
            1
        );

        $columns = collect(DB::select('PRAGMA table_info("'.$table.'")'))
            ->pluck('name')
            ->map(fn ($name) => '"'.$name.'"')
            ->implode(', ');

        $indexes = DB::select(
            "SELECT sql FROM sqlite_master WHERE type = 'index' AND tbl_name = ? AND sql IS NOT NULL",
            [$table]
        );

        DB::statement('PRAGMA foreign_keys = OFF');
        try {
            DB::statement('DROP TABLE IF EXISTS "'.$newTable.'"');
            DB::statement($createSql);
            DB::statement('INSERT INTO "'.$newTable.'" ('.$columns.') SELECT '.$columns.' FROM "'.$table.'"');
            DB::statement('DROP TABLE "'.$table.'"');
            DB::statement('ALTER TABLE "'.$newTable.'" RENAME TO "'.$table.'"');
            foreach ($indexes as $index) {
                DB::statement($index->sql);
            }
        } finally {
            DB::statement('PRAGMA foreign_keys = ON');
        }
    }

    public function down(): void
    {
        // Enum expansions are intentionally not reverted: narrowing them
        // would break rows already written with the new values.
        Schema::dropIfExists('stripe_events');

        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn(array_filter(
                ['currency', 'stripe_refund_id', 'refunded_at'],
                fn ($column) => Schema::hasColumn('payments', $column)
            ));
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(array_filter(
                ['payment_data', 'refund_status', 'refund_request_data', 'refund_amount', 'refund_currency', 'stripe_refund_id', 'refunded_at'],
                fn ($column) => Schema::hasColumn('orders', $column)
            ));
        });

        Schema::table('offline_payments', function (Blueprint $table) {
            $table->dropColumn(array_filter(
                ['requested_by', 'amount', 'currency', 'admin_data', 'paid_at'],
                fn ($column) => Schema::hasColumn('offline_payments', $column)
            ));
        });
    }
};
