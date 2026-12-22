<?php

namespace App\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use App\Services\TenantContext;

/**
 * TenantScope
 *
 * Apply tenant_id = currentTenant->id to all queries for scoped models.
 */
class TenantScope implements Scope
{
    /**
     * Apply the scope to a given Eloquent query builder.
     *
     * @param Builder $builder
     * @param Model $model
     * @return void
     */
    public function apply(Builder $builder, Model $model): void
    {
        $tenant = TenantContext::get();

        if (TenantContext::bypass()) {
            if ($tenant) {
                $builder->where($model->getTable() . '.tenant_id', $tenant->id);
            }
            return;
        }
        if ($tenant) {
            $builder->where($model->getTable() . '.tenant_id', $tenant->id);
        } else {
            $builder->whereRaw('1 = 0');
        }
    }
}