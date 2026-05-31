# Phase 10D — Workspace Actions, cURL Generator & Documentation Export

## What Was Added

Phase 10D made the App Workspace actionable for beginner developers. A developer opening the workspace for the first time can now see real endpoint examples, copy-paste cURL commands, understand request payloads, and export documentation — without leaving the Filament admin panel.

---

## Files Changed

| File | Change |
|------|--------|
| `app/Filament/Resources/StudioApps/Pages/AppWorkspace.php` | Added cURL builder, payload generator, markdown docs exporter, quick actions logic, visitor management guide, enhanced endpoint groups and doc sections |
| `resources/views/filament/resources/studio-apps/pages/app-workspace.blade.php` | Rewritten with expandable endpoint cards, cURL blocks, copy buttons, quick actions panel, enhanced docs, visitor management guidance |
| `tests/Feature/Phase10DWorkspaceActionsTest.php` | 30 new Pest tests covering cURL, payloads, docs, quick actions, visitor management |

---

## Part 2 — cURL Generation Logic

Each endpoint in `getEndpointGroups()` now includes a `curl` key with a ready-to-use cURL example.

### `buildCurl(string $method, string $path, bool $auth, ?string $bodyJson = null): string`

Rules:
- Always uses `https://your-domain.com` as the placeholder domain
- Always includes `Accept: application/json`
- Adds `Authorization: Bearer YOUR_TOKEN` if `$auth === true`
- Adds `Content-Type: application/json` and `-d '...'` if `$bodyJson` is provided
- No trailing backslash on the final line

**Public GET example:**
```
curl -X GET "https://your-domain.com/api/{ns}/status" \
  -H "Accept: application/json"
```

**Authenticated GET example:**
```
curl -X GET "https://your-domain.com/api/{ns}/auth/me" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

**Authenticated POST example with body:**
```
curl -X POST "https://your-domain.com/api/{ns}/auth/register" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{...}'
```

**Media upload example:**
```
curl -X POST "https://your-domain.com/api/{ns}/media" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -F "file=@/path/to/file.pdf" \
  -F "visibility=private"
```

### Endpoint data shape

Each endpoint in `getEndpointGroups()` now returns:
```php
[
  'method' => 'POST',
  'path' => '/api/ns/entities/visitors',
  'auth' => true,
  'description' => 'Create Visitors record',
  'curl' => '...curl string...',
  'body' => '...json string...', // only for POST/PATCH endpoints
  'is_multipart' => true,        // only for media upload
]
```

---

## Part 3 — Request Body Example Logic

### `buildEntityPayload(DynamicEntity $entity): array`

Generates a sample JSON body for POST/PATCH requests.

**Priority 1 — Smart payloads for known Visitor Management entities:**

When `$entity->api_path` matches one of: `visitors`, `hosts`, `visits`, `invitations`, `consents`, a curated realistic payload is returned instead of generated values.

**Priority 2 — Generated from field definitions:**

For all other entities, iterates over required fields only and generates type-appropriate example values:

| Field Type | Example Value |
|------------|---------------|
| `string` | `"Example text"` |
| `text` | `"Example long text"` |
| `integer` | `123` |
| `float` | `99.99` |
| `boolean` | `true` |
| `date` | `"2026-05-31"` |
| `datetime` | `"2026-05-31T10:30:00Z"` |
| `email` | `"user@example.com"` |
| `url` | `"https://example.com"` |
| `enum` | First option in `$field->options`, else `"option_value"` |
| `json` | `{ "key": "value" }` |
| `array` | `["value"]` |
| `media_id` | `1` |

Optional fields are excluded from example payloads.

---

## Part 4 — Docs Export / Copy

### `getApiDocSections(): array`

Returns structured doc sections. Each section now has a `section` key (slug) for targeted access:

| Section slug | Title |
|-------------|-------|
| `getting_started` | Getting Started |
| `base_url` | Base URL |
| `authentication` | Authentication |
| `enabled_features` | Enabled Features |
| `settings` | Settings API (if enabled) |
| `feature_flags` | Feature Flags API (if enabled) |
| `media` | Media API (if enabled) |
| `devices` | Devices API (if enabled) |
| `entity_{api_path}` | Data Model: {Name} (per entity) |
| `response_format` | Response Format |
| `error_codes` | Error Codes |
| `rate_limits` | Rate Limits |

### `generateMarkdownDocs(): string`

Assembles all doc sections into a single Markdown document with:
- H1 heading with app name
- Generated-by timestamp
- H2 heading per section
- Raw section content

### Download API Docs (header action)

A "Download API Docs" header action is registered in `getHeaderActions()`. Clicking it calls `response()->streamDownload()` to return a `.md` file named `api-docs-{namespace}.md`.

### Copy Markdown Docs (in-page button)

Inside the API Documentation section, a "Copy Markdown Docs" button uses Alpine.js `navigator.clipboard.writeText()` to copy the full markdown to clipboard.

---

## Part 5 — Quick Actions

### `getQuickActions(): array`

Returns a list of contextual action items when setup is incomplete. Each item has:
```php
[
  'label' => 'Create API Key',
  'url' => '...',
  'icon' => 'heroicon-o-key',
  'reason' => 'No active API keys — create one to...',
]
```

| Condition | Action shown |
|-----------|-------------|
| No active API keys | Create API Key |
| No active app users | Add App Access |
| Dynamic API enabled, no entities | Create Data Model |
| Dynamic API enabled, entity has no fields | Add Fields to "{Name}" |
| Media enabled, no collections | Create Media Collection |
| Devices enabled, no device types | Create Device Type |

The Setup Actions section only appears in the blade when `getQuickActions()` is non-empty.

---

## Part 6 — Visitor Management Guidance

### `showVisitorManagementGuide(): bool`

Returns `true` when `api_namespace` or app `name` contains the word `visitor` (case-insensitive).

### `getVisitorManagementGuide(): array`

Returns a structured guide with:
- **features**: Recommended feature list
- **settings**: Suggested app setting key/value pairs
- **feature_flags**: Suggested flag keys
- **data_models**: 5 model entries (visitors, hosts, visits, invitations, consents), each with field descriptions, endpoint path, and copyable example JSON payload

The blade section includes:
- Badge row of recommended features
- Settings table
- Feature flag code tags
- Per-model collapsible panels with copyable POST body examples
- Informational callout linking to Dynamic Entities resource

---

## Part 7 — Documentation UX

The API Documentation section in the blade was restructured:

- Section navigation chips at the top (jump links)
- Per-section copy button
- Full "Copy Markdown Docs" button at top of section
- Doc content rendered in monospace `whitespace-pre-wrap` for readable formatting
- Code blocks within docs use backtick fencing

Endpoint Preview section was rewritten with:
- Clickable/expandable endpoint cards (Alpine.js `x-show`)
- Method badge, path, auth badge all in the header row
- Copy path button (stops propagation)
- Expand chevron
- Dark-themed cURL block inside each expanded card
- Yellow-tinted request body block for POST/PATCH
- Multipart note for media upload

---

## What Was Intentionally NOT Built

| Item | Reason |
|------|--------|
| Live API Test Console | Out of scope for Phase 10D — no real HTTP requests |
| One-click Visitor Management template | Requires more complex wizard UX |
| Docusaurus | No external frontend planned |
| PDF/DOCX export | Not needed — Markdown is sufficient |
| Full Dynamic API Builder | Separate initiative |
| New database schema | None required |
| New backend API endpoints | No backend changes |

---

## Tests Added

File: `tests/Feature/Phase10DWorkspaceActionsTest.php` — 30 tests

| Category | Tests |
|----------|-------|
| cURL generation | 6 (namespace, auth header, public endpoint, entity path, POST body) |
| Payload generation | 3 (required fields, enum first option, smart visitor payload) |
| Generated docs | 8 (base URL, response format, error codes, rate limits, features, entity field table) |
| Markdown export | 2 (contains app name, contains section headers) |
| Quick actions | 7 (missing key, access, data model, media collection, device type, fully configured, blade display) |
| Visitor Management | 5 (show/hide logic, data models, feature flags, blade display) |

---

## Test Results

- Phase 10D tests: **30 passed**
- Original AppWorkspace tests: **25 passed**
- Full test suite: **494 passed, 0 failed**

---

## Deferred for Phase 10E

- Live API test console (send real HTTP requests from workspace)
- One-click Visitor Management template wizard
- Per-endpoint response shape preview
- Schema diff / changelog between versions
- Workspace activity graph (requests over time)
- Postman/OpenAPI collection export
