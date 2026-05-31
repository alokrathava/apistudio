<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('api-logs:prune --days=30')->daily()->description('Prune old API request logs');

// Requires Laravel scheduler: * * * * * cd /path-to-app && php artisan schedule:run >> /dev/null 2>&1
Schedule::command('api-health:evaluate')->everyFifteenMinutes()->description('Evaluate API health and create alert records');
