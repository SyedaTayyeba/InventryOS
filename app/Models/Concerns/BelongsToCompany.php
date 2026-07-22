<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * Applied to every tenant-owned model (Product, Warehouse, StockMovement, etc).
 *
 * This is the actual tenant-isolation mechanism: a global scope that filters
 * every query to the authenticated user's company_id. Without this, "multi-tenancy"
 * is just a foreign key that a forgotten ->where() clause can leak past.
 *
 * Platform admins (company_id === null) are NOT scoped, since they legitimately
 * need cross-tenant visibility for the admin console.
 */
trait BelongsToCompany
{
    protected static function bootBelongsToCompany(): void
    {
        static::addGlobalScope('company', function (Builder $builder) {
            $user = Auth::user();

            if ($user && $user->company_id) {
                $builder->where($builder->getModel()->getTable() . '.company_id', $user->company_id);
            }
        });

        static::creating(function ($model) {
            if (empty($model->company_id) && Auth::check() && Auth::user()->company_id) {
                $model->company_id = Auth::user()->company_id;
            }
        });
    }

    /**
     * Escape hatch for platform admin screens / queued jobs that run outside
     * a request's auth context and need to see all tenants explicitly.
     */
    public function scopeWithoutTenantScope(Builder $query): Builder
    {
        return $query->withoutGlobalScope('company');
    }
}
