<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
 public function up(): void { if (DB::getDriverName()==='mysql') DB::statement("ALTER TABLE orders MODIFY payment_status ENUM('unpaid','pending','paid','refunded','failed') NOT NULL DEFAULT 'unpaid'"); }
 public function down(): void { if (DB::getDriverName()==='mysql') DB::statement("ALTER TABLE orders MODIFY payment_status ENUM('unpaid','paid') NOT NULL DEFAULT 'unpaid'"); }
};
