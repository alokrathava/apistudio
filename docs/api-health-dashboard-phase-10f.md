# API Health Dashboard — Phase 10F

## What Was Built

Phase 10F adds an **API Health Dashboard** section to each App Workspace. Using existing `ApiRequestLog` data, operators can immediately see whether their API is healthy, track request volume and error rates, identify failing and slow endpoints, and review recent critical errors — all within the Filament admin UI with no external monitoring services.

---

## Where It Lives

The health dashboard is a collapsible `<x-filament::section>` in the App Workspace Blade view, rendered between the Overview Cards and the Readiness Checklist.

**File:** `resources/views/filament/resources/studio-apps/pages/app-workspace.blade.php`

All data logic lives in the `AppWorkspace` Livewire page class:

**File:** `app/Filament/Resources/StudioApps/Pages/AppWorkspace.php`

---

## Health State Logic

The health state badge is computed by `getHealthState()` and depends on `getHealthMetrics()` over the selected time window.

| State | Condition |
|---|---|
| **No Traffic Yet** | Zero `ApiRequestLog` records in the selected time range |
| **Healthy** | Error rate < 5%, no 5xx errors, average duration < 1000 ms |
| **Warning** | Error rate ≥ 5%, or ≥ 1 server error, or avg duration ≥ 1000 ms |
| **Critical** | Error rate > 15%, or 5xx rate > 5%, or avg duration > 2500 ms |

Critical conditions are evaluated before warning conditions.

---

## Time Range Filter

A `wire:model.live` select on the Livewire property `$healthTimeRange` (default `'24h'`) controls the analysis window.

| Option | Value | Cutoff |
|---|---|---|
| Last 1 hour | `1h` | `now()->subHour()` |
| Last 24 hours | `24h` | `now()->subDay()` |
| Last 7 days | `7d` | `now()->subDays(7)` |
| Last 30 days | `30d` | `now()->subDays(30)` |

All health data — metrics, breakdown, trend, failing endpoints, slowest endpoints, critical errors — respects the selected range.

---

## Metrics Included

`getHealthMetrics()` returns:

| Metric | Source |
|---|---|
| Total Requests | `count(*)` |
| Successful Requests | `status_code` BETWEEN 200 and 299 |
| Client Errors | `status_code` BETWEEN 400 and 499 |
| Server Errors | `status_code` BETWEEN 500 and 599 |
| Error Rate | `(4xx + 5xx) / total × 100` |
| Avg Response Time | `avg(duration_ms)` |
| Slowest Response | `max(duration_ms)` |
| Last Request Time | `max(created_at)` |

---

## Status Code Breakdown

`getStatusCodeBreakdown()` groups all logs in the time range into five families:

- **2xx Success** — color: success
- **3xx Redirect** — color: info
- **4xx Client Error** — color: warning
- **5xx Server Error** — color: danger
- **Unknown** — color: gray

Each family shows count, percentage, and a Tailwind-rendered bar (no charting package).

---

## Request Trend

`getRequestTrend()` groups logs by time bucket, using PHP grouping (no DB-level date formatting, ensuring SQLite/MySQL compatibility):

| Time range | Bucket format |
|---|---|
| Last 1 hour | `H:i` (per minute) |
| Last 24 hours | `Y-m-d H:00` (per hour) |
| Last 7 / 30 days | `Y-m-d` (per day) |

Each bucket shows: total requests, error count, error rate.

Rendered as a lightweight HTML table with a Tailwind bar column. No chart packages installed.

---

## Top Failing Endpoints

`getTopFailingEndpoints()` returns up to 10 endpoint groups (`method + path`) where `status_code >= 400`, ordered by error count descending.

Columns: Method, Path, Error Count, Last Status Code, Last Error Time, Last Error Message (truncated to 80 chars), link to most recent API log.

---

## Slowest Endpoints

`getSlowestEndpoints()` returns up to 10 endpoint groups ordered by `avg(duration_ms)` descending, filtering rows where `duration_ms IS NOT NULL`.

Columns: Method, Path, Avg Duration (ms), Max Duration (ms), Request Count, Latest Time, link to most recent API log.

---

## Recent Critical Errors

`getRecentCriticalErrors()` returns up to 10 most recent logs where:
- `status_code >= 500`, OR
- `error_message IS NOT NULL`

Each row shows: time (diffForHumans), method, path, status code, duration, error message, link to log detail.

**Empty state:** "No critical errors in this time range." shown with a success badge when no matching logs exist.

---

## Visual Alerts Scope

No actual email, Slack, or webhook alerts are sent in Phase 10F.

Visual alert indicators only:
- **Warning badge** — amber, shown in the health badge
- **Critical badge** — red, shown in the health badge
- **Recommended action panel** — styled panel that changes color and copy based on health state

---

## Recommended Actions

`getHealthRecommendation()` returns contextual guidance:

| State | Recommendation |
|---|---|
| No Traffic | Send a test request using the API Test Console to start recording traffic. |
| Critical (5xx) | High server error rate detected. Inspect recent critical errors in API Logs below. |
| Critical (slow) | API responses are very slow. Review slowest endpoints and payload sizes. |
| Critical (high error rate) | High error rate detected. Review validation errors, auth tokens, and endpoint payloads. |
| Warning (5xx) | One or more server errors detected. Check critical errors below and review server logs. |
| Warning (slow) | Response times are elevated. Review slowest endpoints and payload sizes. |
| Warning (errors) | Elevated error rate detected. Review validation errors, auth tokens, and endpoint payloads. |
| Healthy | API is healthy. Continue monitoring requests and errors. |

---

## Visitor Management Guidance

For apps where `api_namespace` or `name` contains "visitor" (checked by the existing `showVisitorManagementGuide()`), a contextual tips panel appears in the health section.

`getVisitorManagementHealthGuidance()` returns:
- High 4xx errors on the visits endpoint may mean required fields are missing.
- 401/403 errors may mean the receptionist app token or App Access is misconfigured.
- 422 errors may mean visitor payload validation failed — check required fields.
- Slow media endpoints may indicate large consent or photo uploads.
- Device check-in failures may mean the kiosk token or device status is invalid.

---

## What Was Intentionally Not Built

- Email alerts
- Slack alerts
- Webhook alerts
- Configurable alert thresholds (user-defined)
- Alert history table
- External monitoring integrations (Datadog, New Relic, OpenTelemetry)
- Charting packages (Chart.js, Recharts, etc.)
- Public health status page
- Per-endpoint health detail panel in the API Endpoints section (deferred)

---

## Next Phase Recommendation

**Phase 10G — API Health Alerts & Threshold Configuration**

Options:
- Configurable per-app thresholds stored in `AppSettings`
- Email alerts when health state changes to Critical
- Alert history table (`app_health_alerts`)
- Slack / webhook integration
- Scheduled health check job with alerting
