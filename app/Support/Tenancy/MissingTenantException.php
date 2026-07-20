<?php

namespace App\Support\Tenancy;

use RuntimeException;

class MissingTenantException extends RuntimeException
{
    public function __construct(string $modelClass)
    {
        parent::__construct(
            "Cannot create {$modelClass} without a bound estate. ".
            'Resolve the tenant context (ResolveEstate middleware) or set estate_id explicitly inside app/Modules/HQ.'
        );
    }
}
