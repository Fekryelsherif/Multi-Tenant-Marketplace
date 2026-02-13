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
        Schema::create('support_tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('user_fname');
            $table->string('user_lname');
            $table->string('user_email');
            $table->string('user_phone')->nullable();
            $table->enum('user_role', ['customer','service_provider','tenant_admin'])->nullable();
            $table->string('subject')->nullable();
            $table->text('problem')->nullable();
            $table->text('suggestion')->nullable();
            $table->json('tenant_snapshot')->nullable();
            $table->enum('status', ['open','in_progress','closed'])->default('open');
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['tenant_id','user_id','status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('support_tickets');
    }
};
