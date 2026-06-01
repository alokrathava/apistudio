# Phase 10H — Alert Notifications

## What Was Built

App-scoped health alert email notifications, delivery history tracking, notification configuration via AppSettings, and workspace visibility for API Studio.

---

## Notification Setting Keys and Defaults

All keys are stored in the `app_settings` table per-app.

| Key | Default | Description |
|---|---|---|
| `health_notifications_enabled` | `false` | Master toggle for notifications |
| `health_notify_warning` | `false` | Send notifications for warning-level alerts |
| `health_notify_critical` | `true` | Send notifications for critical-level alerts |
| `health_notification_emails` | `[]` | Comma-separated email addresses |
| `health_notification_cooldown_minutes` | `60` | Minimum minutes between duplicate notifications |
| `health_notification_digest_enabled` | `false` | Digest mode (structure only, not yet active) |
| `health_notification_digest_frequency` | `daily` | `daily` or `hourly` |
| `health_webhook_notifications_enabled` | `false` | Webhook toggle (planned, not yet active) |
| `health_webhook_url` | `null` | Webhook endpoint URL |
| `health_webhook_secret` | `null` | Webhook signing secret (never exposed in UI or logs) |

**Email example configuration:**

```
health_notifications_enabled = true
health_notify_critical = true
health_notification_emails = ops@example.com,dev@example.com
health_notification_cooldown_minutes = 30
```

---

## Email Notification Behavior

- Notification class: `App\Notifications\Health\AppHealthAlertTriggeredNotification`
- Channel: Laravel `mail` via `Notification::route('mail', $email)`
- Subject format: `[API Studio] {Level} alert for {App Name}`
- Content includes: alert type, title, message, triggered time, key metrics, recommended action, links to App Workspace and Alert Details
- Does **not** include: secrets, tokens, full request/response payloads, webhook secret, SMTP credentials
- Uses Laravel Markdown mail format via `MailMessage`

---

## Notification History Table

Table: `app_health_alert_notifications`

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | Primary key |
| `app_health_alert_id` | bigint | FK → `app_health_alerts` (cascade delete) |
| `studio_app_id` | bigint | FK → `studio_apps` (cascade delete) |
| `channel` | string | `email`, `webhook`, `internal` |
| `recipient` | string nullable | Email address or endpoint |
| `status` | string | `pending`, `sent`, `failed`, `skipped` |
| `subject` | string nullable | Email subject line |
| `payload` | json nullable | Non-sensitive metadata only |
| `error_message` | text nullable | Failure or skip reason |
| `sent_at` | timestamp nullable | When successfully sent |
| `failed_at` | timestamp nullable | When delivery failed |
| `created_at` / `updated_at` | timestamps | Standard Laravel timestamps |

Model: `App\Models\AppHealthAlertNotification`

Helpers: `isPending()`, `isSent()`, `isFailed()`, `isSkipped()`, `markSent()`, `markFailed(string $message)`, `markSkipped(string $reason)`

---

## Notifier Service

Class: `App\Services\Health\AppHealthAlertNotifier`

**Logic flow:**
1. Load `AppHealthNotificationSettings` for the app
2. Return early if `notifications_enabled = false`
3. Return early if warning alert and `notify_warning = false`
4. Return early if critical alert and `notify_critical = false`
5. Return early if no valid email recipients
6. For each email: check cooldown → create history record → send → mark sent/failed

**Cooldown check:** Before sending for a given `studio_app_id + channel + recipient + alert.type + alert.level`, if a `sent` notification exists within `cooldown_minutes`, the notification is skipped without creating a duplicate record.

**Exception handling:** All exceptions are caught and logged. Notification failures never propagate to the evaluator.

---

## Notification Settings Service

Class: `App\Services\Health\AppHealthNotificationSettings`

- Reads all AppSettings for the app
- Parses comma-separated email strings, filters invalid emails via `filter_var`
- Never returns the raw `health_webhook_secret` value in `toSafeArray()` (only returns `has_webhook_secret: bool`)
- Safe defaults on all missing/invalid values

---

## Command/Evaluator Integration

`AppHealthEvaluator::evaluateAndPersist()` calls `(new AppHealthAlertNotifier)->notify($alert)` immediately after creating each new alert.

- Dry-run (`--dry-run`): no alerts created, no notifications sent
- Duplicate open alert detected: alert skipped, no notification
- Notification failure: logged as warning, alert evaluation continues

---

## Filament Resources

### AppHealthAlertNotificationResource

- Navigation group: **Observability**
- Navigation label: **Alert Notifications**
- Navigation sort: 4 (after Health Alerts at 3)
- Pages: List (read-only), View (read-only)
- No create / edit / delete UI
- Filters: API App, channel, status
- Columns: API App, Alert, channel, recipient, status badge, sent_at, failed_at, created_at
- View shows: all fields + payload (collapsible, monospace)

---

## Workspace Notification Panel

A new collapsible **Alert Notifications** section appears in the App Workspace (collapsed by default) showing:

- Notification enabled/disabled status
- Warning and critical notification toggles
- Configured recipient email addresses
- Cooldown minutes
- Webhook status (planned/disabled note)
- Last 5 recent notifications with status icon, recipient, alert title, timestamp
- Link to full Alert Notifications resource
- Guidance text for configuring via App Settings

If notifications are disabled: shows a banner with instructions to enable via `health_notifications_enabled`.  
If no recipients configured: shows a warning with instructions to add `health_notification_emails`.

---

## RBAC / Permissions

Resource key: `app_health_alert_notification`

| Role | view_any | view | create | update | delete | force_delete |
|---|---|---|---|---|---|---|
| super_admin | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ |
| admin | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ |
| operator | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ |
| viewer | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ |

Policy: `App\Policies\AppHealthAlertNotificationPolicy` — uses `HasAdminPolicy` trait, overrides `create()` → false, `update()` → false, `delete()` → requires `force_delete` permission.

The `app_health_alert_notification` resource is added to `readOnlyResources` in `AdminPermissionSeeder` so create/update/delete/restore are not granted to admin or operator.

---

## Visitor Management Notification Guidance

For Visitor Management APIs, configure `health_notification_emails` to include:
- Operations team for critical 5xx spikes (visitor check-in failures)
- Dev team for high 422 validation errors (kiosk/PWA payload format issues)
- Admin for 401/403 spikes (expired receptionist tokens or missing App Access)
- Slow media upload warnings notify when consent PDFs or badge photos are too large

Recommended cooldown: `30` minutes for fast-paced visitor flow environments.

---

## Webhook Scope (Deferred)

Webhook notifications are **structure-only** in Phase 10H:
- Settings (`health_webhook_url`, `health_webhook_secret`) are stored and readable
- `AppHealthNotificationSettings::hasWebhookSecret()` returns a boolean, not the secret
- Webhook delivery is **not yet implemented**
- The workspace shows: "Webhook notifications are planned but not yet active"
- Slack integration is deferred to a future phase using the webhook mechanism

---

## What Was Intentionally Not Built

- Slack-specific integration
- PagerDuty / Opsgenie / external monitoring integration
- Public status page
- Incident escalation / on-call policies
- Notification template UI
- User preference center
- Retry queue system (beyond Laravel's built-in)
- Digest email delivery (structure only)
- Actual webhook delivery
- Any public API behavior changes

---

## Next Phase Recommendation

**Phase 10I — Alert Digest & Webhook Delivery**

- Implement digest email (daily/hourly summary of alerts)
- Implement webhook delivery with HMAC signing
- Add retry logic for failed notifications
- Add manual "Resend Notification" action in Health Alerts resource
- Consider Slack webhook support via generic webhook mechanism
