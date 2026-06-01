# Phase 10I — Alert Digest & Webhook Delivery

## What Was Built

Phase 10I adds two new notification delivery channels for health alerts:

1. **Digest emails** — periodic summaries (hourly/daily) of alert activity for an API App
2. **Generic webhook delivery** — real-time JSON POST to a configured URL when a new alert is triggered, with optional HMAC SHA-256 signing

Both channels are app-scoped, auditable, and build on the Phase 10H notification infrastructure (settings, history, cooldown).

---

## Digest Settings

Configured per app via AppSettings keys:

| Key | Default | Description |
|-----|---------|-------------|
| `health_notification_digest_enabled` | `false` | Enable digest emails for this app |
| `health_notification_digest_frequency` | `daily` | `hourly` or `daily` |
| `health_notification_emails` | `[]` | Comma-separated recipient emails (shared with alert notifications) |

Invalid frequency values fall back to `daily` safely.

---

## Digest Command

```bash
php artisan api-health:send-digest [options]
```

| Option | Description |
|--------|-------------|
| `--app=<namespace_or_id>` | Restrict to a specific app |
| `--frequency=hourly\|daily` | Override the frequency (ignores app setting) |
| `--dry-run` | Print what would be sent, create nothing |
| `--force` | Skip duplicate-send check for testing |

### Behavior

1. Finds all active, enabled StudioApps (or a specific one via `--app`)
2. Skips apps where notifications are disabled or digest is disabled
3. Skips apps with no valid recipient emails
4. Determines time window: `hourly` = last 1 hour, `daily` = last 24 hours
5. Checks if a digest was already sent for the same app/recipient/frequency in the current period (uses `sent_at >= periodStart`)
6. Queries `app_health_alerts` for the period
7. Sends `AppHealthAlertDigestNotification` via Laravel Mail
8. Creates an `AppHealthAlertNotification` record with `notification_type: digest` in payload
9. Marks record sent/failed
10. Never fails the entire command if one app/email fails

### Duplicate Prevention

Before sending, checks:
```sql
WHERE studio_app_id = ?
  AND channel = 'email'
  AND recipient = ?
  AND status = 'sent'
  AND JSON_EXTRACT(payload, '$.notification_type') = 'digest'
  AND JSON_EXTRACT(payload, '$.frequency') = ?
  AND sent_at >= [period_start]
```

Use `--force` to bypass this check when testing.

---

## Digest Schedule

Registered in `routes/console.php`:

```php
// Runs every hour — skips apps without hourly digest enabled
Schedule::command('api-health:send-digest --frequency=hourly')->hourly();

// Runs daily at 08:00 — skips apps without daily digest enabled
Schedule::command('api-health:send-digest --frequency=daily')->dailyAt('08:00');
```

### Scheduler cron requirement

The Laravel scheduler must be running:
```
* * * * * cd /path-to-project && php artisan schedule:run >> /dev/null 2>&1
```

---

## Digest Email Content

Subject: `[API Studio] {Hourly|Daily} Health Digest — {App Name}`

Content includes:
- Period covered (start → end)
- Total alerts triggered
- Open / critical / warning / acknowledged / resolved counts
- Top 3 alert types by frequency
- Latest 10 alerts with level and triggered timestamp
- Link to App Workspace
- Link to Health Alerts resource
- Recommended action if open/critical alerts exist
- Footer guidance for adjusting digest settings

Content never includes: secrets, tokens, raw payloads, webhook secrets.

---

## Webhook Settings

Configured per app via AppSettings keys:

| Key | Default | Description |
|-----|---------|-------------|
| `health_webhook_notifications_enabled` | `false` | Enable webhook delivery |
| `health_webhook_url` | `null` | Target URL (must be a valid URL) |
| `health_webhook_secret` | `null` | Optional HMAC secret for payload signing |

The webhook secret is **never** exposed in UI, logs, or notification history payloads. The safe settings array exposes only `has_webhook_secret: true/false`.

---

## Webhook Behavior

When a health alert is created and webhook notifications are enabled:

1. `AppHealthAlertNotifier` calls `AppHealthWebhookDelivery::deliver($alert)`
2. Builds JSON payload (see below)
3. Adds HMAC signature header if secret is configured
4. Sends POST with 5-second timeout, no redirect following
5. Creates `AppHealthAlertNotification` record with `channel=webhook`
6. Marks sent (2xx) or failed (non-2xx or exception)
7. Webhook failure never breaks alert evaluation

### Webhook Payload Example

```json
{
  "event": "api_studio.health_alert.triggered",
  "delivery_id": "550e8400-e29b-41d4-a716-446655440000",
  "app": {
    "id": 1,
    "name": "Visitor Management SaaS",
    "api_namespace": "visitor-management"
  },
  "alert": {
    "id": 10,
    "level": "critical",
    "status": "open",
    "type": "high_error_rate",
    "title": "High error rate detected",
    "message": "Error rate is 18.5%, exceeding the 10% critical threshold.",
    "triggered_at": "2026-05-31T10:30:00+00:00"
  },
  "metrics": {
    "total_requests": 100,
    "error_rate": 18.5,
    "server_errors": null,
    "avg_duration_ms": 890
  }
}
```

### Webhook Headers

```
Content-Type: application/json
Accept: application/json
User-Agent: API-Studio-Webhook/1.0
X-API-Studio-Event: api_studio.health_alert.triggered
X-API-Studio-Delivery: <uuid>
X-API-Studio-Signature: sha256=<hmac>   (only when secret is configured)
```

---

## HMAC Signing

When `health_webhook_secret` is set:

```
signature = hash_hmac('sha256', rawJsonPayload, webhookSecret)
header = "X-API-Studio-Signature: sha256=" + signature
```

The receiver verifies by computing `sha256=` + `hash_hmac('sha256', rawBody, sharedSecret)` and comparing to the header value.

The secret is **never** included in the payload or stored in the notification history record.

---

## Notification History

Both digest and webhook deliveries create `AppHealthAlertNotification` records:

| Field | Digest | Webhook |
|-------|--------|---------|
| `channel` | `email` | `webhook` |
| `app_health_alert_id` | `null` | alert ID |
| `recipient` | email address | webhook host (e.g. `hooks.example.com`) |
| `subject` | digest subject | `api_studio.health_alert.triggered` |
| `payload.notification_type` | `digest` | `alert` |
| `payload.frequency` | `hourly` or `daily` | — |
| `payload.hmac_signed` | — | `true`/`false` |
| `status` | sent/failed | sent/failed/skipped |

The `app_health_alert_id` column was made nullable in this phase to support digest records.

---

## Retry Behavior

### Command

```bash
php artisan api-health:retry-notifications [options]
```

| Option | Description |
|--------|-------------|
| `--app=<namespace_or_id>` | Restrict to a specific app |
| `--channel=email\|webhook` | Filter by channel |
| `--all` | Include pending records too (default: failed only) |
| `--dry-run` | Print what would be retried, send nothing |

### What gets retried

- **Failed email (alert):** Re-sends `AppHealthAlertTriggeredNotification` for the original alert
- **Failed email (digest):** Re-sends `AppHealthAlertDigestNotification` using the original period from the payload
- **Failed webhook:** Re-sends via `AppHealthWebhookDelivery` if webhook is still enabled and URL configured
- **Skipped records:** Not retried by default (use `--all` to include pending)

The same record is updated in place (status reset to pending, then marked sent/failed). No duplicate records are created.

---

## App Workspace Updates

The Alert Notifications panel now shows:

- Notifications enabled/disabled
- Warning / critical toggles
- Cooldown minutes
- **Digest status** (enabled + frequency badge)
- **Webhook status** (enabled badge)
- Webhook host (host only, never full URL with credentials)
- HMAC secret status (configured/not set badge)
- Latest digest: recipient + sent time
- Latest webhook: status badge + sent time
- Recent 8 notifications with channel, type (Alert vs Digest), status, recipient, timestamp
- **Recent failures panel** with error messages and retry command hint

---

## Filament Resource Updates

The Alert Notifications resource now includes:

### New table columns
- **Type** badge: `Alert` (info) or `Digest` (success), read from `payload.notification_type`

### New filters
- **Digest Only** — shows only digest records
- **Alert Only** — shows only non-digest records

### View page
- **Type** badge in Notification Details
- Payload section description: "Sanitized delivery metadata. Does not contain secrets."
- Alert placeholder: "Digest or no specific alert" (for digest records with null alert)

---

## Security Rules

- Webhook secrets are never logged, stored in history, or returned by `toSafeArray()`
- History payloads store only sanitized metadata
- Webhook URL is shown as host-only in the Workspace panel
- SMTP passwords and tokens are never included in digest content
- No raw request/response payloads are stored

---

## Visitor Management Guidance

### Digest examples
- **Daily digest** for building/security operations — review overnight alert summary each morning
- **Hourly digest** for high-traffic reception environments — catch escalating kiosk issues early

### Webhook examples
- Send critical check-in failures (`high_error_rate` on `/visitors`) to internal ops monitoring endpoint
- Send high 422 validation spikes to developer webhook for real-time investigation
- Send `slow_response_time` alerts to performance monitoring tool

Webhook URLs support any HTTP endpoint. Slack incoming webhook URLs work out of the box (JSON body is posted).

---

## What Was Intentionally Not Built

- Slack-specific message formatting or Slack app integration
- PagerDuty / Opsgenie integrations
- Public status page
- Incident escalation policies
- User preference center / notification template editor
- External monitoring integrations (Datadog, New Relic)
- Complex queue infrastructure for webhook retries (standard job queue was not added)
- React/Vue/Svelte frontend
- Public-facing documentation (Docusaurus)

---

## Next Phase Recommendation

**Phase 10J — Notification Channels & Integrations**

- Slack integration via incoming webhook with formatted message blocks
- PagerDuty / Opsgenie alert forwarding
- Per-user notification preferences
- Notification template customization
- Queueable webhook delivery with automatic exponential backoff
