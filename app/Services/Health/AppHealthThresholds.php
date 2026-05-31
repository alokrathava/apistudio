<?php

namespace App\Services\Health;

use App\Models\StudioApp;

/**
 * Reads per-app health alert thresholds from AppSettings, falling back to safe defaults.
 * All threshold keys use the health_ prefix in AppSettings.
 */
class AppHealthThresholds
{
    private const DEFAULTS = [
        'warning_error_rate_percent' => 5.0,
        'critical_error_rate_percent' => 15.0,
        'warning_avg_duration_ms' => 1000.0,
        'critical_avg_duration_ms' => 2500.0,
        'warning_5xx_rate_percent' => 1.0,
        'critical_5xx_rate_percent' => 5.0,
        'minimum_requests_for_alert' => 5,
        'alert_window_minutes' => 60,
        'alerts_enabled' => true,
    ];

    private StudioApp $app;

    /** @var array<string, mixed> */
    private array $settings;

    public function __construct(StudioApp $app)
    {
        $this->app = $app;
        $this->settings = $app->appSettings
            ->where('is_private', false)
            ->pluck('value', 'key')
            ->merge(
                $app->appSettings
                    ->where('is_private', true)
                    ->pluck('value', 'key')
            )
            ->all();
    }

    public static function for(StudioApp $app): self
    {
        return new self($app);
    }

    public function warningErrorRatePercent(): float
    {
        return $this->float('health_warning_error_rate_percent', self::DEFAULTS['warning_error_rate_percent']);
    }

    public function criticalErrorRatePercent(): float
    {
        return $this->float('health_critical_error_rate_percent', self::DEFAULTS['critical_error_rate_percent']);
    }

    public function warningAvgDurationMs(): float
    {
        return $this->float('health_warning_avg_duration_ms', self::DEFAULTS['warning_avg_duration_ms']);
    }

    public function criticalAvgDurationMs(): float
    {
        return $this->float('health_critical_avg_duration_ms', self::DEFAULTS['critical_avg_duration_ms']);
    }

    public function warning5xxRatePercent(): float
    {
        return $this->float('health_warning_5xx_rate_percent', self::DEFAULTS['warning_5xx_rate_percent']);
    }

    public function critical5xxRatePercent(): float
    {
        return $this->float('health_critical_5xx_rate_percent', self::DEFAULTS['critical_5xx_rate_percent']);
    }

    public function minimumRequestsForAlert(): int
    {
        return $this->int('health_minimum_requests_for_alert', self::DEFAULTS['minimum_requests_for_alert']);
    }

    public function alertWindowMinutes(): int
    {
        return $this->int('health_alert_window_minutes', self::DEFAULTS['alert_window_minutes']);
    }

    public function alertsEnabled(): bool
    {
        $raw = $this->settings['health_alerts_enabled'] ?? null;

        if ($raw === null) {
            return self::DEFAULTS['alerts_enabled'];
        }

        if (is_bool($raw)) {
            return $raw;
        }

        return in_array(strtolower((string) $raw), ['true', '1', 'yes', 'on'], true);
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'warning_error_rate_percent' => $this->warningErrorRatePercent(),
            'critical_error_rate_percent' => $this->criticalErrorRatePercent(),
            'warning_avg_duration_ms' => $this->warningAvgDurationMs(),
            'critical_avg_duration_ms' => $this->criticalAvgDurationMs(),
            'warning_5xx_rate_percent' => $this->warning5xxRatePercent(),
            'critical_5xx_rate_percent' => $this->critical5xxRatePercent(),
            'minimum_requests_for_alert' => $this->minimumRequestsForAlert(),
            'alert_window_minutes' => $this->alertWindowMinutes(),
            'alerts_enabled' => $this->alertsEnabled(),
        ];
    }

    private function float(string $key, float $default): float
    {
        $raw = $this->settings[$key] ?? null;

        if ($raw === null) {
            return $default;
        }

        $value = filter_var($raw, FILTER_VALIDATE_FLOAT);

        return $value !== false && $value >= 0 ? $value : $default;
    }

    private function int(string $key, int $default): int
    {
        $raw = $this->settings[$key] ?? null;

        if ($raw === null) {
            return $default;
        }

        $value = filter_var($raw, FILTER_VALIDATE_INT);

        return $value !== false && $value >= 0 ? $value : $default;
    }
}
