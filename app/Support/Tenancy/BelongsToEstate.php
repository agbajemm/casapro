<?php

namespace App\Support\Tenancy;

use Illuminate\Database\Eloquent\Builder;

trait BelongsToEstate
{
    protected static function bootBelongsToEstate(): void
    {
        static::addGlobalScope('estate', function (Builder $q) {
            if ($estateId = app(TenantContext::class)->id()) {
                $q->where($q->getModel()->getTable().'.estate_id', $estateId);
            }
        });

        static::creating(function ($model) {
            $model->estate_id ??= app(TenantContext::class)->id()
                ?? throw new MissingTenantException($model::class);
        });
    }

    /**
     * Legal only inside app/Modules/HQ. See PLAYBOOK Section 4.3.
     */
    public static function withoutEstateScope(): Builder
    {
        return static::withoutGlobalScope('estate');
    }
}
