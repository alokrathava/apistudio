<?php

namespace App\Policies;

use App\Policies\Concerns\HasAdminPolicy;

class MediaCollectionPolicy
{
    use HasAdminPolicy;

    protected function resourceName(): string
    {
        return 'media_collection';
    }
}
