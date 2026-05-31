<?php

namespace App\Console\Commands;

use App\Models\ApiRequestLog;
use Carbon\Carbon;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('api-logs:prune {--days=30 : Delete logs older than this many days} {--dry-run : Report count without deleting}')]
#[Description('Prune API request logs older than the specified number of days')]
class PruneApiRequestLogs extends Command
{
    public function handle(): int
    {
        $days = (int) $this->option('days');

        if ($days < 1) {
            $this->error('--days must be a positive integer.');

            return self::FAILURE;
        }

        $cutoff = Carbon::now()->subDays($days);
        $query = ApiRequestLog::where('created_at', '<', $cutoff);
        $count = $query->count();

        if ($this->option('dry-run')) {
            $this->info("[dry-run] {$count} log(s) would be deleted (older than {$days} days, before {$cutoff->toDateString()}).");

            return self::SUCCESS;
        }

        $query->delete();

        $this->info("Deleted {$count} API request log(s) older than {$days} days.");

        return self::SUCCESS;
    }
}
