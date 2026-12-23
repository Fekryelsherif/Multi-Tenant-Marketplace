<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * TiDB rejects an ALTER that positions a new column after another
     * column added in the same statement, so add each column in its own
     * Schema::table call. The hasColumn guards also make the migration
     * safe to re-run after a partially applied attempt.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('orders', 'notes')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->string('notes')->nullable()->after('total_amount');
            });
        }

        if (! Schema::hasColumn('orders', 'payment_method')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->enum('payment_method', ['stripe', 'offline'])->default('stripe')->after('notes');
            });
        }

        if (! Schema::hasColumn('orders', 'payment_status')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->enum('payment_status', ['unpaid', 'paid'])->default('unpaid')->after('payment_method');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['payment_status', 'payment_method', 'notes'] as $column) {
            if (Schema::hasColumn('orders', $column)) {
                Schema::table('orders', function (Blueprint $table) use ($column) {
                    $table->dropColumn($column);
                });
            }
        }
    }
};
