<?php

namespace App\Models\Concerns;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Builder;

/**
 * Adds "where tenant_id = the current faculty" to every query on the model, so no controller can forget it.
 */
trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope('tenant', function (Builder $query): void {
            if ($tenant = Tenant::current()) {
                $query->where($query->qualifyColumn('tenant_id'), $tenant->id);
            }
        });
    }
}
