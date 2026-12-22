<?php
namespace Tests\Feature;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
class DemoSeederTest extends TestCase {
 use RefreshDatabase;
 public function test_demo_seeder_is_idempotent(): void {
  putenv('DEMO_USER_PASSWORD=DemoPassword123!'); $_ENV['DEMO_USER_PASSWORD']='DemoPassword123!'; $_SERVER['DEMO_USER_PASSWORD']='DemoPassword123!';
  foreach(['DEMO_TENANT_ADMIN_EMAIL'=>'ta@demo.test','DEMO_PROVIDER_EMAIL'=>'p@demo.test','DEMO_CUSTOMER_EMAIL'=>'c@demo.test','DEMO_BETA_ADMIN_EMAIL'=>'bta@demo.test','DEMO_BETA_PROVIDER_EMAIL'=>'bp@demo.test','DEMO_BETA_CUSTOMER_EMAIL'=>'bc@demo.test'] as $k=>$v){putenv("$k=$v");$_ENV[$k]=$v;$_SERVER[$k]=$v;}
  (new DemoSeeder)->run(); $counts=[DB::table('tenants')->count(),DB::table('users')->count(),DB::table('orders')->count(),DB::table('invoices')->count()];
  (new DemoSeeder)->run(); $this->assertSame($counts,[DB::table('tenants')->count(),DB::table('users')->count(),DB::table('orders')->count(),DB::table('invoices')->count()]);
  $this->assertSame(6,DB::table('users')->count()); $this->assertSame(3,DB::table('orders')->count());
 }
}
