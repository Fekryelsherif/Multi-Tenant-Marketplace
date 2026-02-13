<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('subscription_id')->nullable()->constrained('tenant_subscriptions')->nullOnDelete();
            $table->string('type')->default('order');
            $table->string('number')->unique();
            $table->decimal('amount', 12, 2);
            $table->string('currency', 10)->default('EGP');
            $table->text('metadata')->nullable();
            $table->string('pdf_path')->nullable();
            $table->enum('status', ['active','inactive'])->default('active');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('issued_at')->nullable();
            $table->timestamps();
            $table->index(['tenant_id','type','status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
