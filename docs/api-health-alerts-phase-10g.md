# Phase 10G — API Health Alerts & Threshold Configuration

## What Was Built

Phase 10G answers: **"When my API becomes unhealthy, how do I define thresholds, see alert history, and know what triggered the alert?"**

### Components

| Component | Location |
|-----------|----------|
| Migration | `database/migrations/2026_05_31_233951_create_app_health_alerts_table.php` |
| Model | `app/Models/AppHealthAlert.php` |
| Factory | `database/factories/AppHealthAlertFactory.php` |
| Thresholds Service | `app/Services/Health/AppHealthThresholds.php` |
| Evaluator Service | `app/Services/Health/AppHealthEvaluator.php` |
| Artisan Command | `app/Console/Commands/EvaluateApiHealth.php` |
| Filament Resource | `app/Filament/Resources/AppHealthAlerts/` |
| Policy | `app/Policies/AppHealthAlertPolicy.php` |
| Workspace Updates | `app/Filament/Resources/StudioApps/Pages/AppWorkspace.php` |
| Blade View Updates | `resources/views/filament/resources/studio-apps/pages/app-workspace.blade.php` |
| Tests | `tests/Feature/Phase10GHealthAlertsTest.php` |

---

## Threshold Configuration

### Setting Keys

All threshold keys are stored as `AppSettings` with the `health_` prefix. If a setting is missing, safe defaults apply.

| Setting Key | Default | Description |
|---|---|---|
| `health_warning_error_rate_percent` | `5` | Error rate % to trigger warning |
| `health_critical_error_rate_percent` | `15` | Error rate % to trigger critical |
| `health_warning_avg_duration_ms` | `1000` | Avg response ms to trigger warning |
| `health_critical_avg_duration_ms` | `2500` | Avg response ms to trigger critical |
| `health_warning_5xx_rate_percent` | `1` | 5xx rate % to trigger warning |
| `health_critical_5xx_rate_percent` | `5` | 5xx rate % to trigger critical |
| `health_minimum_requests_for_alert` | `5` | Minimum requests required to evaluate |
| `health_alert_window_minutes` | `60` | Time window in minutes for evaluation |
| `health_alerts_enabled` | `true` | Whether alerts are created for this app |

### How to Override

Add an `AppSetting` for the target app with `key` = the setting key above and `value` = the new value. The `AppHealthThresholds` service reads these at evaluation time and falls back to defaults for missing or invalid values.

### AppHealthThresholds Service

```php
$thresholds = AppHealthThresholds::for($app);

$thresholds->warningErrorRatePercent();   // float
$thresholds->criticalErrorRatePercent();  // float
$thresholds->warningAvgDurationMs();      // float
$thresholds->criticalAvgDurationMs();     // float
$thresholds->warning5xxRatePercent();     // float
$thresholds->critical5xxRatePercent();    // float
$thresholds->minimumRequestsForAlert();   // int
$thresholds->alertWindowMinutes();        // int
$thresholds->alertsEnabled();             // bool
$thresholds->toArray();                   // all values as array
```

---

## Alert History Table (`app_health_alerts`)

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | Primary key |
| `studio_app_id` | foreignId | Cascade delete on app removal |
| `level` | string | `warning` or `critical` |
| `status` | string | `open`, `acknowledged`, `resolved` |
| `type` | string | `high_error_rate`, `high_5xx_rate`, `slow_response_time`, `critical_error_detected`, `no_traffic`, `custom` |
| `title` | string | Human-readable alert title |
| `message` | text | Detailed explanation |
| `metrics` | json | Snapshot of metrics at trigger time |
| `triggered_at` | timestamp | When the alert was first fired |
| `acknowledged_at` | timestamp | When acknowledged |
| `resolved_at` | timestamp | When resolved |
| `acknowledged_by_user_id` | foreignId | Admin who acknowledged |
| `resolved_by_user_id` | foreignId | Admin who resolved |

### AppHealthAlert Model Helpers

```php
$alert->isWarning();        // bool
$alert->isCritical();       // bool
$alert->isOpen();           // bool
$alert->isAcknowledged();   // bool
$alert->isResolved();       // bool
$alert->acknowledge($user); // sets status=acknowledged, timestamps, user
$alert->resolve($user);     // sets status=resolved, timestamps, user
```

---

## Alert Evaluation Logic

### AppHealthEvaluator

```php
$evaluator = AppHealthEvaluator::for($app);

// Returns alert candidates (not persisted)
$candidates = $evaluator->evaluate();

// Evaluate and persist (skips duplicates)
$created = $evaluator->evaluateAndPersist();

// Dry-run mode (counts but doesn't save)
$created = $evaluator->evaluateAndPersist(dryRun: true);
```

### Alert Conditions

| Condition | Type | Trigger |
|---|---|---|
| Error rate ≥ warning threshold | `high_error_rate` | warning |
| Error rate ≥ critical threshold | `high_error_rate` | critical |
| 5xx rate ≥ warning threshold | `high_5xx_rate` | warning |
| 5xx rate ≥ critical threshold | `high_5xx_rate` | critical |
| Avg duration ≥ warning threshold | `slow_response_time` | warning |
| Avg duration ≥ critical threshold | `slow_response_time` | critical |

### Minimum Requests Guard

If total requests in the alert window is less than `health_minimum_requests_for_alert` (default: 5), no alert candidates are produced. This prevents noisy alerts on low-traffic apps.

### Duplicate Prevention

Before creating a new alert, the evaluator checks for an existing **open** alert with the same `studio_app_id`, `type`, and `level` within the alert window. If one exists, no duplicate is created. Resolved alerts can trigger new ones.

---

## Artisan Command

```bash
php artisan api-health:evaluate
```

### Options

| Option | Description |
|---|---|
| `--app=<namespace_or_id>` | Evaluate only one specific app |
| `--dry-run` | Print candidates without creating records |
| `--window=<minutes>` | Override alert window (uses threshold default otherwise) |

### Examples

```bash
# Evaluate all active apps
php artisan api-health:evaluate

# Dry-run to preview what would fire
php artisan api-health:evaluate --dry-run

# Evaluate a specific app
php artisan api-health:evaluate --app=my-visitor-api

# Test with a specific window
php artisan api-health:evaluate --window=15
```

The command:
- Skips soft-deleted, disabled, or non-active apps
- Skips apps with `health_alerts_enabled=false` setting
- Prints status per app (`Healthy`, `[warning]`, `[critical]`)
- Reports total alerts created

---

## Schedule

Registered in `routes/console.php`:

```php
Schedule::command('api-health:evaluate')->everyFifteenMinutes();
```

To activate the scheduler on your server, add this cron entry:

```
* * * * * cd /path/to/apistudio && php artisan schedule:run >> /dev/null 2>&1
```

---

## Filament Resource

**Navigation:** Observability → Health Alerts

### List Page

Columns: API App, Level (badge), Status (badge), Type, Title, Triggered At, Acknowledged At, Resolved At

Filters: API App, Level, Status, Type

Record actions: Acknowledge, Resolve (both guarded by `update:app_health_alert` permission, visibility depends on current status)

### View Page

Shows: API App, Level, Status, Type, Title, Message, Triggered At, Acknowledged By/At, Resolved By/At, Metrics snapshot (collapsible key-value)

Header actions: Acknowledge (visible when open), Resolve (visible when not resolved)

---

## App Workspace Alert Panel

A new **API Health Alerts** section is shown in the App Workspace for every app.

**When no alerts:** Shows a green "No open health alerts" banner.

**When alerts exist:** Shows:
- Critical count badge (red)
- Warning count badge (yellow)
- Link to Health Alerts resource filtered by app
- Latest open alert card with title, message, type, triggered time
- Acknowledge / Resolve buttons directly on the card
- Full list of open alerts (if more than one)

**Always shows:** Health Thresholds summary table with all 9 threshold values and instructions for overriding via AppSettings.

**Visitor Management apps:** Shows additional alert guidance specific to Visitor Management patterns.

---

## RBAC / Permissions

Resource key: `app_health_alert`

| Role | Permissions |
|---|---|
| super_admin | All (view, update, delete, force_delete) |
| admin | view_any, view, update, delete, restore |
| operator | view_any, view, update |
| viewer | view_any, view |

The `create` permission is never granted — alerts are created only by the evaluator command/schedule. The `update` permission covers acknowledge and resolve actions.

---

## Visitor Management Alert Guidance

For apps whose `api_namespace` or `name` contains "visitor", the workspace shows:

- High 422 errors on visitors/visits endpoints may mean required fields or enum options are wrong.
- 401/403 spikes may mean the receptionist token or App Access is misconfigured.
- 5xx errors on media endpoints may mean upload or storage issues.
- Slow media endpoints may mean large consent PDFs or badge photos.
- Device check-in failures may mean the kiosk token or device status is invalid.

---

## What Was Intentionally NOT Built

- Email notifications
- Slack notifications
- Webhook notifications
- External monitoring integrations (Datadog, PagerDuty, etc.)
- Public status page
- OpenTelemetry integration
- Alert escalation policies
- Incident management system
- No-traffic alert (visual only, no alert record created)
- New public API behavior

---

## Next Phase Recommendation

**Phase 10H — Alert Notifications** could add:
- Email notifications when an alert reaches critical level
- Slack/webhook notification channels (configurable per app)
- Per-app notification preferences stored in AppSettings
- Digest emails for open alerts

Or alternatively:
- **Phase 10H — Advanced Observability**: Request sampling, payload size tracking, endpoint-level SLO targets, alert escalation (warning → critical promotion).
