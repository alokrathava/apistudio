<?php

namespace App\Services\Health;

use App\Models\AppHealthAlert;
use App\Models\StudioApp;
use Illuminate\Support\Carbon;

/**
 * Evaluates current API health for a StudioApp and produces alert candidates.
 * Uses ApiRequestLog data and AppHealthThresholds to determine health level.
 */
class AppHealthEvaluator
{
    private StudioApp $app;

    private AppHealthThresholds $thresholds;

    public function __construct(StudioApp $app, AppHealthThresholds $thresholds)
    {
        $this->app = $app;
        $this->thresholds = $thresholds;
    }

    public static function for(StudioApp $app): self
    {
        return new self($app, AppHealthThresholds::for($app));
    }

    /**
     * Evaluate and return alert candidates (not persisted).
     *
     * @return array<int, array{
     *   level: string,
     *   type: string,
     *   title: string,
     *   message: string,
     *   metrics: array<string, mixed>,
     * }>
     */
    public function evaluate(): array
    {
        $cutoff = Carbon::now()->subMinutes($this->thresholds->alertWindowMinutes());
        $metrics = $this->computeMetrics($cutoff);

        if ($metrics['total'] === 0) {
            return [];
        }

        if ($metrics['total'] < $this->thresholds->minimumRequestsForAlert()) {
            return [];
        }

        $candidates = [];

        $errorRateCandidate = $this->checkErrorRate($metrics);
        if ($errorRateCandidate !== null) {
            $candidates[] = $errorRateCandidate;
        }

        $fivexxCandidate = $this->check5xxRate($metrics);
        if ($fivexxCandidate !== null) {
            $candidates[] = $fivexxCandidate;
        }

        $durationCandidate = $this->checkAvgDuration($metrics);
        if ($durationCandidate !== null) {
            $candidates[] = $durationCandidate;
        }

        return $candidates;
    }

    /**
     * Evaluate and persist non-duplicate alert records.
     * Returns the number of alerts created.
     */
    public function evaluateAndPersist(bool $dryRun = false): int
    {
        if (! $this->thresholds->alertsEnabled()) {
            return 0;
        }

        $candidates = $this->evaluate();
        $created = 0;
        $windowStart = Carbon::now()->subMinutes($this->thresholds->alertWindowMinutes());

        foreach ($candidates as $candidate) {
            if ($this->duplicateOpenAlertExists($candidate['type'], $candidate['level'], $windowStart)) {
                continue;
            }

            if (! $dryRun) {
                $alert = AppHealthAlert::create([
                    'studio_app_id' => $this->app->id,
                    'level' => $candidate['level'],
                    'status' => 'open',
                    'type' => $candidate['type'],
                    'title' => $candidate['title'],
                    'message' => $candidate['message'],
                    'metrics' => $candidate['metrics'],
                    'triggered_at' => now(),
                ]);

                (new AppHealthAlertNotifier)->notify($alert);
            }

            $created++;
        }

        return $created;
    }

    /**
     * Compute raw health metrics for the given time window.
     *
     * @return array{
     *   total: int,
     *   error_count: int,
     *   server_errors: int,
     *   error_rate: float,
     *   server_error_rate: float,
     *   avg_duration_ms: float|null,
     * }
     */
    public function computeMetrics(Carbon $cutoff): array
    {
        $base = $this->app->apiRequestLogs()->where('created_at', '>=', $cutoff);

        $total = $base->count();

        if ($total === 0) {
            return [
                'total' => 0,
                'error_count' => 0,
                'server_errors' => 0,
                'error_rate' => 0.0,
                'server_error_rate' => 0.0,
                'avg_duration_ms' => null,
            ];
        }

        $errors = (clone $base)->where('status_code', '>=', 400)->count();
        $serverErrors = (clone $base)->whereBetween('status_code', [500, 599])->count();
        $avgDuration = (clone $base)->whereNotNull('duration_ms')->avg('duration_ms');

        return [
            'total' => $total,
            'error_count' => $errors,
            'server_errors' => $serverErrors,
            'error_rate' => round(($errors / $total) * 100, 2),
            'server_error_rate' => round(($serverErrors / $total) * 100, 2),
            'avg_duration_ms' => $avgDuration !== null ? round((float) $avgDuration, 1) : null,
        ];
    }

    /**
     * @param  array<string, mixed>  $metrics
     * @return array<string, mixed>|null
     */
    private function checkErrorRate(array $metrics): ?array
    {
        $rate = $metrics['error_rate'];

        if ($rate >= $this->thresholds->criticalErrorRatePercent()) {
            return [
                'level' => 'critical',
                'type' => 'high_error_rate',
                'title' => 'Critical error rate: '.number_format($rate, 1).'%',
                'message' => "Error rate is {$rate}% (threshold: {$this->thresholds->criticalErrorRatePercent()}%). {$metrics['error_count']} errors out of {$metrics['total']} requests.",
                'metrics' => $metrics,
            ];
        }

        if ($rate >= $this->thresholds->warningErrorRatePercent()) {
            return [
                'level' => 'warning',
                'type' => 'high_error_rate',
                'title' => 'Elevated error rate: '.number_format($rate, 1).'%',
                'message' => "Error rate is {$rate}% (threshold: {$this->thresholds->warningErrorRatePercent()}%). {$metrics['error_count']} errors out of {$metrics['total']} requests.",
                'metrics' => $metrics,
            ];
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $metrics
     * @return array<string, mixed>|null
     */
    private function check5xxRate(array $metrics): ?array
    {
        $rate = $metrics['server_error_rate'];

        if ($rate >= $this->thresholds->critical5xxRatePercent()) {
            return [
                'level' => 'critical',
                'type' => 'high_5xx_rate',
                'title' => 'Critical 5xx rate: '.number_format($rate, 1).'%',
                'message' => "5xx server error rate is {$rate}% (threshold: {$this->thresholds->critical5xxRatePercent()}%). {$metrics['server_errors']} server errors out of {$metrics['total']} requests.",
                'metrics' => $metrics,
            ];
        }

        if ($rate >= $this->thresholds->warning5xxRatePercent()) {
            return [
                'level' => 'warning',
                'type' => 'high_5xx_rate',
                'title' => 'Elevated 5xx rate: '.number_format($rate, 1).'%',
                'message' => "5xx server error rate is {$rate}% (threshold: {$this->thresholds->warning5xxRatePercent()}%). {$metrics['server_errors']} server errors out of {$metrics['total']} requests.",
                'metrics' => $metrics,
            ];
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $metrics
     * @return array<string, mixed>|null
     */
    private function checkAvgDuration(array $metrics): ?array
    {
        $avg = $metrics['avg_duration_ms'];

        if ($avg === null) {
            return null;
        }

        if ($avg >= $this->thresholds->criticalAvgDurationMs()) {
            return [
                'level' => 'critical',
                'type' => 'slow_response_time',
                'title' => 'Critical response time: '.number_format($avg, 0).'ms avg',
                'message' => "Average response time is {$avg}ms (threshold: {$this->thresholds->criticalAvgDurationMs()}ms).",
                'metrics' => $metrics,
            ];
        }

        if ($avg >= $this->thresholds->warningAvgDurationMs()) {
            return [
                'level' => 'warning',
                'type' => 'slow_response_time',
                'title' => 'Slow response time: '.number_format($avg, 0).'ms avg',
                'message' => "Average response time is {$avg}ms (threshold: {$this->thresholds->warningAvgDurationMs()}ms).",
                'metrics' => $metrics,
            ];
        }

        return null;
    }

    private function duplicateOpenAlertExists(string $type, string $level, Carbon $since): bool
    {
        return AppHealthAlert::where('studio_app_id', $this->app->id)
            ->where('type', $type)
            ->where('level', $level)
            ->where('status', 'open')
            ->where('triggered_at', '>=', $since)
            ->exists();
    }
}
