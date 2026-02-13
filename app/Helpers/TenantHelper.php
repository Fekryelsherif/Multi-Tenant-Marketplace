<?php

namespace App\Helpers;

use App\Models\Tenant;

class TenantHelper
{
    public static function createIfMissing(array $payload): Tenant
    {
        if (empty($payload['name']) || empty($payload['domain'])) {
            return Tenant::first();
        }
        $tenant = Tenant::where('domain', $payload['domain'])->orWhere('name', $payload['name'])->first();
        if ($tenant) return $tenant;
        return Tenant::create([
            'name' => $payload['name'],
            'domain' => $payload['domain'],
        ]);
    }
}