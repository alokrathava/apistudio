<?php

namespace App\Policies;

use App\Policies\Concerns\HasAdminPolicy;

class MediaItemPolicy
{
    use HasAdminPolicy;

    protected function resourceName(): string
    {
        return 'media_item';
    }
}
