<?php

namespace App\Support\Tenancy;

use App\Modules\Core\Models\Estate;

class TenantContext
{
    private ?Estate $estate = null;

    public function set(Estate $estate): void
    {
        $this->estate = $estate;
    }

    public function clear(): void
    {
        $this->estate = null;
    }

    public function id(): ?int
    {
        return $this->estate?->id;
    }

    public function estate(): ?Estate
    {
        return $this->estate;
    }

    public function hasTenant(): bool
    {
        return $this->estate !== null;
    }
}
