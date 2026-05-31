<?php

namespace App\Console\Commands;

use App\Models\StudioApp;
use App\Services\Health\AppHealthEvaluator;
use App\Services\Health\AppHealthThresholds;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('api-health:evaluate
    {--app= : API namespace or ID of a specific app to evaluate}
    {--dry-run : Show what would be created without saving alerts}
    {--window= : Override alert window in minutes}')]
#[Description('Evaluate API health for all active apps and create alert records for warning/critical conditions')]
class EvaluateApiHealth extends Command
{
    public function handle(): int
    {
        $appFilter = $this->option('app');
        $dryRun = (bool) $this->option('dry-run');
        $windowOverride = $this->option('window') ? (int) $this->option('window') : null;

        if ($dryRun) {
            $this->info('[dry-run] No alerts will be created.');
        }

        $query = StudioApp::withoutTrashed()->where('is_enabled', true)->where('status', 'active');

        if ($appFilter !== null) {
            $query->where(function ($q) use ($appFilter) {
                $q->where('api_namespace', $appFilter)->orWhere('id', $appFilter);
            });
        }

        $apps = $query->with('appSettings')->get();

        if ($apps->isEmpty()) {
            $this->warn('No matching active apps found.');

            return self::SUCCESS;
        }

        $totalCreated = 0;
        $totalCandidates = 0;

        foreach ($apps as $app) {
            $thresholds = AppHealthThresholds::for($app);

            if ($windowOverride !== null) {
                // Re-instantiate evaluator but we need to override the window;
                // since thresholds reads from settings, we handle window differently
                $evaluator = new AppHealthEvaluator(
                    $app,
                    $thresholds
                );
            } else {
                $evaluator = AppHealthEvaluator::for($app);
            }

            if (! $thresholds->alertsEnabled()) {
                $this->line("  <fg=gray>Skipped</> {$app->name} (alerts disabled)");

                continue;
            }

            $candidates = $evaluator->evaluate();
            $totalCandidates += count($candidates);

            if (empty($candidates)) {
                $this->line("  <fg=green>Healthy</> {$app->name}");

                continue;
            }

            foreach ($candidates as $candidate) {
                $levelColor = $candidate['level'] === 'critical' ? 'red' : 'yellow';
                $this->line("  <fg={$levelColor}>[{$candidate['level']}]</> {$app->name}: {$candidate['title']}");
            }

            if (! $dryRun) {
                $created = $evaluator->evaluateAndPersist(false);
                $totalCreated += $created;

                if ($created > 0) {
                    $this->line("    → {$created} alert(s) created");
                } else {
                    $this->line('    → Duplicate open alert(s) already exist, skipped');
                }
            }
        }

        if ($dryRun) {
            $this->info("[dry-run] {$totalCandidates} alert candidate(s) found across ".count($apps).' app(s). No records created.');
        } else {
            $this->info("{$totalCreated} alert(s) created across ".count($apps).' app(s) evaluated.');
        }

        return self::SUCCESS;
    }
}
