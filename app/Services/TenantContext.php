<?php

namespace App\Services;

use App\Models\Tenant;

class TenantContext
{
    /**
     * @var Tenant|null
     */
    protected static $tenant = null;

    public static function set(?Tenant $tenant): void
    {
        static::$tenant = $tenant;
    }

    public static function get(): ?Tenant
    {
        return static::$tenant;
    }

    public static function has(): bool
    {
        return static::$tenant !== null;
    }

    public static function clear(): void
    {
        static::$tenant = null;
    }
}