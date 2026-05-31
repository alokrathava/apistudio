<?php

namespace App\Policies;

use App\Policies\Concerns\HasAdminPolicy;

class DynamicRecordPolicy
{
    use HasAdminPolicy;

    protected function resourceName(): string
    {
        return 'dynamic_record';
    }
}
