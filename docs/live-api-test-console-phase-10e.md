# Live API Test Console — Phase 10E

## What Was Built

Phase 10E adds a **Live API Test Console** to the App Workspace. It lets developers select an endpoint, optionally supply a Bearer token and JSON body, send a real HTTP request through the existing API middleware, and inspect the response — all without leaving the Filament admin panel.

The console answers the question: **"Can I test this API right here and debug the result?"**

---

## Access Path

Open any API App → Workspace → **API Test Console** section (collapsible, below the API Endpoints section).

Route: `filament.admin.resources.studio-apps.workspace` — same page as before, no new routes.

---

## Endpoint Selection Logic

### `getTestableEndpoints(): array`

Returns a flat array indexed by a unique string key (e.g. `status`, `auth.login`, `entities.visitors.create`). Each entry carries:

| Field | Type | Description |
|-------|------|-------------|
| `key` | string | Unique identifier |
| `group` | string | Optgroup label in the selector |
| `label` | string | Human-friendly `METHOD — Description` |
| `method` | string | HTTP verb (GET, POST, PATCH, DELETE) |
| `path` | string | Full API path with real namespace resolved |
| `auth` | bool | Whether a Bearer token is required |
| `body` | string\|null | Pre-filled JSON body (from Phase 10D payload generator) |
| `destructive` | bool | Requires explicit checkbox confirmation |
| `multipart` | bool | Cannot be tested in console |
| `testable` | bool | Whether the console can send this request |
| `disabled_reason` | string\|null | Why the endpoint is not testable |
| `description` | string | Short explanation |

### Endpoint groups

| Group | Endpoints included |
|-------|-------------------|
| Status | GET status (always included) |
| Auth | register, login, me, logout (if auth module enabled) |
| Settings | GET settings (if module enabled) |
| Feature Flags | GET feature-flags (if module enabled) |
| Media | upload (cURL only), list (if module enabled) |
| Devices | register, check-in, me (if module enabled) |
| Dynamic API | list data models + per-entity list/create (if module enabled) |

### Non-testable endpoints

| Endpoint | Reason |
|----------|--------|
| Media upload | Multipart form-data — use cURL example |
| DELETE /entities/{entity}/{record} | Requires an existing record ID — use cURL |

---

## Request Execution Approach

### Method: Laravel HTTP Client

```php
$url = rtrim(config('app.url'), '/') . $path;
Http::withHeaders($headers)->timeout(15)->connectTimeout(5)->withoutRedirecting()->{method}($url, $data);
```

- Uses `APP_URL` from the environment.
- The request travels through the real API middleware stack (including `api.log`, throttle, `studio-app.resolve`, auth).
- Does not bypass any existing middleware or controllers.
- `withoutRedirecting()` prevents silent redirect following.

### APP_URL validation

If `APP_URL` is empty or does not start with `http`, the console shows a friendly error:

> APP_URL is not configured. Set APP_URL=http://localhost (or your app URL) in .env and restart the server.

### Timing

Duration is measured with `microtime(true)` around the HTTP client call, reported in milliseconds.

---

## Safety Rules

| Rule | Implementation |
|------|----------------|
| Public GET endpoints need no token | `auth: false` — token input hidden |
| Auth-required endpoints block send without token | Returns error before sending |
| Destructive endpoints (`auth.logout`) require checkbox | `confirmDestructive` must be `true` |
| DELETE with record ID not testable | `testable: false` + `disabled_reason` |
| Media upload not testable | `testable: false` + multipart warning |
| Tokens are not stored in DB | Only in Livewire component state (session only) |
| Token does not appear in response output | Response body comes from API, not request |
| Existing PayloadRedactor runs on API logs | The `LogApiRequest` middleware handles redaction automatically |

---

## Auth Behavior

- If an endpoint has `auth: true`, the Bearer Token input field is shown.
- The token is placed in the `Authorization: Bearer {token}` header.
- The token is a Livewire public property (`testBearerToken`) stored only in the server-side Livewire component state — never in the database.
- The token is not displayed in the response output.
- When the page is refreshed, `testBearerToken` resets to `''`.

---

## Response Display

After a successful send:

- **Status code** with colored badge (green = 2xx, yellow = 4xx, red = 5xx)
- **Duration** in milliseconds
- **Timestamp** (HH:MM:SS) of when the request was sent
- **Response body** formatted as pretty-printed JSON (plain text fallback for non-JSON)
- Responses longer than 8 KB are truncated with a `[Response truncated]` notice
- Copy button on the response body

---

## API Log Matching

After every sent request, the console queries `ApiRequestLog` for a recent match:

```php
ApiRequestLog::where('studio_app_id', $app->id)
    ->where('method', $method)
    ->where('path', $path)
    ->where('created_at', '>=', now()->subSeconds(30))
    ->latest('created_at')
    ->first();
```

- Since `LogApiRequest` middleware writes the log synchronously during the request, the log is already present by the time the HTTP client returns.
- If found, the console shows the log's status code, duration, and a link to `admin/api-request-logs/{id}`.
- If not found (e.g. Observability module disabled), shows: "No matching API log found yet."

---

## Visitor Management Examples

For apps named or namespaced with "visitor", the console supports:

| Action | Endpoint | Body |
|--------|----------|------|
| GET status | `/api/visitor-management/status` | None |
| Create visitor | `POST /api/visitor-management/entities/visitors` | Smart payload (Priya Shah, priya@example.com…) |
| Create visit | `POST /api/visitor-management/entities/visits` | Smart payload (visitor_id, host_email…) |
| List visitors | `GET /api/visitor-management/entities/visitors` | None |
| List visits | `GET /api/visitor-management/entities/visits` | None |

Smart payloads are reused from the Phase 10D `buildEntityPayload()` method.

---

## What Was Intentionally NOT Built

| Item | Reason |
|------|--------|
| Media file upload in console | Multipart is complex and risky; cURL example is sufficient |
| Persistent request history table | `ApiRequestLog` already captures real requests |
| Multi-user saved test requests | Out of scope for this phase |
| Environment variable manager | Not needed |
| OAuth client flow | Not applicable |
| Automatic token generation from password | Security concern |
| OpenAPI/Postman export | Deferred |
| React/Vue frontend | Filament-only policy |
| Docusaurus | Deferred |

---

## Files Created / Changed

| File | Change |
|------|--------|
| `app/Filament/Resources/StudioApps/Pages/AppWorkspace.php` | Added 13 Livewire properties, `getTestableEndpoints()`, `getSelectedEndpoint()`, `updatedSelectedEndpointKey()`, `sendTestRequest()`, `findMatchingLog()` |
| `resources/views/filament/resources/studio-apps/pages/app-workspace.blade.php` | Added API Test Console section between API Endpoints and API Documentation |
| `tests/Feature/Phase10ELiveApiTestConsoleTest.php` | 24 new Pest tests |
| `docs/live-api-test-console-phase-10e.md` | This document |

---

## Test Results

- **Phase 10E tests**: 24 passing
- **Full suite**: 518 passing (494 pre-existing + 24 new)
- **Pint**: Clean

---

## Next Phase Recommendation — Phase 10F

Suggested focus: **API Health Dashboard & Alerts**

Answer the question: **"Is my API healthy right now, and was it healthy yesterday?"**

Possible features:
- Hourly/daily request volume chart (Filament chart widget or lightweight SVG)
- Error rate trends (% 4xx and 5xx over time)
- Top failing endpoints by error count
- Average response time over last 24h
- Alert threshold configuration (e.g. "notify when error rate exceeds 5%")
- Per-endpoint breakdown in the workspace

This would complete the observability loop: deploy → test (10E) → monitor (10F).
