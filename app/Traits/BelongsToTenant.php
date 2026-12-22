<?php

namespace App\Traits;

use App\Scopes\TenantScope;
use App\Services\TenantContext;

/**
 * Trait BelongsToTenant
 *
 * Attach this trait to models that must be scoped to the current tenant.
 * This trait adds a global scope as well as sets tenant_id on creating.
 */
trait BelongsToTenant
{
    /**
     * Boot the trait and add the global scope.
     */
    protected static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope());

        static::creating(function ($model) {
            $tenant = TenantContext::get();
            if ($tenant && !TenantContext::bypass()) {
                // Assign tenant_id automatically for new models
                $model->tenant_id = $tenant->id;
            }
        });
    }
}