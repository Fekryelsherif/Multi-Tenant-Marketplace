<?php

namespace App\Services;

use App\Models\Tenant;

class TenantContext
{
    /**
     * @var Tenant|null
     */
    protected static $tenant = null;
    protected static bool $bypass = false;

    public static function set(?Tenant $tenant, bool $bypass = false): void
    {
        static::$tenant = $tenant;
        static::$bypass = $bypass;
    }

    public static function bypass(): bool
    {
        return static::$bypass;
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
        static::$bypass = false;
    }
}