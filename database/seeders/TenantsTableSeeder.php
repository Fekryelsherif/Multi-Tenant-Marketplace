<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Tenant;

class TenantsTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Tenant::firstOrCreate([
            'slug' => 'alpha',
        ], [
            'name' => 'Tenant Alpha',
            'domain' => 'alpha.local',
            'commission_rate' => 12.0,
            'settings' => null,
            'is_active' => true,
        ]);

        Tenant::firstOrCreate([
            'slug' => 'beta',
        ], [
            'name' => 'Tenant Beta',
            'domain' => 'beta.local',
            'commission_rate' => 15.0,
            'settings' => null,
            'is_active' => true,
        ]);

        Tenant::firstOrCreate([
            'slug' => 'gamma',
        ], [
            'name' => 'Tenant Gamma',
            'domain' => 'gamma.local',
            'commission_rate' => 10.0,
            'settings' => null,
            'is_active' => true,
        ]);
    }
}