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

        Schema::table('payments', function (Blueprint $table) {
            if (! Schema::hasColumn('payments', 'currency')) {
                $table->string('currency', 3)->default('EGP');
            }
            if (! Schema::hasColumn('payments', 'stripe_refund_id')) {
                $table->string('stripe_refund_id')->nullable();
            }
            if (! Schema::hasColumn('payments', 'refunded_at')) {
                $table->timestamp('refunded_at')->nullable();
            }
        });

        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'payment_data')) {
                $table->json('payment_data')->nullable();
            }
            if (! Schema::hasColumn('orders', 'refund_status')) {
                $table->string('refund_status')->default('none')->index();
            }
            if (! Schema::hasColumn('orders', 'refund_request_data')) {
                $table->json('refund_request_data')->nullable();
            }
            if (! Schema::hasColumn('orders', 'refund_amount')) {
                $table->decimal('refund_amount', 12, 2)->nullable();
            }
            if (! Schema::hasColumn('orders', 'refund_currency')) {
                $table->string('refund_currency', 3)->default('EGP');
            }
            if (! Schema::hasColumn('orders', 'stripe_refund_id')) {
                $table->string('stripe_refund_id')->nullable();
            }
            if (! Schema::hasColumn('orders', 'refunded_at')) {
                $table->timestamp('refunded_at')->nullable();
            }
        });

        Schema::table('offline_payments', function (Blueprint $table) {
            if (! Schema::hasColumn('offline_payments', 'requested_by')) {
                $table->unsignedBigInteger('requested_by')->nullable()->index();
            }
            if (! Schema::hasColumn('offline_payments', 'amount')) {
                $table->decimal('amount', 12, 2)->nullable();
            }
            if (! Schema::hasColumn('offline_payments', 'currency')) {
                $table->string('currency', 3)->default('EGP');
            }
            if (! Schema::hasColumn('offline_payments', 'admin_data')) {
                $table->json('admin_data')->nullable();
            }
            if (! Schema::hasColumn('offline_payments', 'paid_at')) {
                $table->timestamp('paid_at')->nullable();
            }
        });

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
