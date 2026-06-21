<?php

namespace App\Models\Concerns;

use App\Support\Tenant;
use Illuminate\Database\Eloquent\Builder;

/**
 * TenantScoped trait — dual-mode tenant isolation.
 *
 * SCHEMA MODE (PostgreSQL, production):
 *   When a tenant schema is active (search_path = t_biller_xyz, public),
 *   all queries naturally hit the tenant's own tables. The biller_id global
 *   scope is a no-op in this mode. Do NOT add ->where('biller_id', ...) in
 *   controllers - the schema isolation handles it automatically.
 *
 * COLUMN MODE (legacy / migration period):
 *   When running against the shared public schema (e.g. during data migration
 *   or on MySQL), the global scope adds WHERE biller_id = ? automatically.
 *
 * IMPORTANT: Controllers should NOT filter by biller_id explicitly.
 * The trait handles tenant isolation automatically.
 *
 * Once all data is migrated to schemas and biller_id columns are dropped from
 * tenant tables, this trait can be removed from models entirely.
 */
trait TenantScoped
{
    protected static function bootTenantScoped(): void
    {
        static::addGlobalScope('tenant', function (Builder $builder) {
            // In schema-per-tenant mode the search_path already isolates data.
            // We only apply the biller_id filter when we're in the public schema
            // (i.e. no tenant is active, or we're in a migration/landlord context).
            if (Tenant::schema() !== 'public') {
                return;
            }

            $tenantId = Tenant::id();
            if ($tenantId) {
                $builder->where($builder->getModel()->getTable().'.biller_id', $tenantId);
            }
        });

        static::creating(function ($model) {
            // Only auto-stamp biller_id when in public schema (column-mode).
            if (Tenant::schema() !== 'public') {
                return;
            }

            if (isset($model->biller_id) && $model->biller_id) {
                return;
            }

            $tenantId = Tenant::id();
            if ($tenantId) {
                $model->biller_id = $tenantId;
            }
        });
    }

    /**
     * Check if running in schema mode (not public schema).
     * Useful for controllers that need to know the isolation mode.
     */
    public static function isSchemaMode(): bool
    {
        return Tenant::schema() !== 'public';
    }
}
