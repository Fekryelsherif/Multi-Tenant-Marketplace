<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('notes')->nullable()->after('total_amount');
            $table->enum('payment_method', ['stripe', 'offline'])->default('stripe')->after('notes');
            $table->enum('payment_status', ['unpaid', 'paid'])->default('unpaid')->after('payment_method');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
          $table->dropColumn(['payment_method', 'payment_status','notes']);

        });
    }
};