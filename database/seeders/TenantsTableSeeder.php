<?php
namespace Database\Seeders;
use App\Models\Tenant;
use Illuminate\Database\Seeder;
class TenantsTableSeeder extends Seeder {
 public function run(): void {
  foreach ([['alpha','Tenant Alpha'],['beta','Tenant Beta'],['gamma','Tenant Gamma']] as [$slug,$name]) {
   Tenant::updateOrCreate(['slug'=>$slug],['name'=>$name,'domain'=>$slug.'.demo.test','settings'=>['demo'=>true],'is_active'=>true]);
  }
 }
}
