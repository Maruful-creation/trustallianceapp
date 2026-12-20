<?php

namespace App\Support;

use App\Models\Company;

class CompanyContext
{
    private ?int $companyId = null;

    public function set(?int $companyId): void
    {
        $this->companyId = $companyId;
    }

    public function id(): ?int
    {
        return $this->companyId;
    }

    public function company(): ?Company
    {
        return $this->companyId === null ? null : Company::query()->find($this->companyId);
    }
}
