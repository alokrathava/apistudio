# API Studio — API Routes Reference

All API routes are scoped to a **Studio App** via its `api_namespace`.  
Base path: `/api/{app_namespace}/`

---

## App Namespace

Every request must include the app's `api_namespace` as the first path segment.  
If the namespace does not exist, the API returns `404`.  
If the app is disabled, the API returns `403 APP_DISABLED`.  
If the app is in maintenance mode, the API returns `503 APP_MAINTENANCE`.  
If the app is archived, the API returns `410 APP_ARCHIVED`.

---

## Response Shape

### Success

```json
{
  "success": true,
  "message": "Optional message",
  "data": { ... },
  "meta": { "current_page": 1, "last_page": 1, "per_page": 25, "total": 10 }
}
```

### Error

```json
{
  "success": false,
  "message": "Human-readable message",
  "errors": { "field": ["Validation message"] },
  "code": "MACHINE_CODE"
}
```

---

## Authentication

API Studio uses Laravel Sanctum bearer tokens.

Include in requests as:

```
Authorization: Bearer <token>
```

Tokens are obtained via the **login** or **register** endpoints and are scoped per app.

---

## Rate Limits

| Endpoint group         | Limit          |
|------------------------|----------------|
| Login                  | 10/min per IP  |
| Register               | 5/min per IP   |
| Public read endpoints  | 60/min per IP  |
| Media upload           | 10/min per user/IP |
| Write endpoints        | 30/min per user/IP |

Rate-limited responses return HTTP `429 Too Many Requests`.

---

## Auth Endpoints

### POST /api/{app}/auth/register

Register a new user and create an active membership for this app.

**Auth required:** No  
**Rate limit:** 5/min per IP

**Request:**
```json
{
  "name": "Jane Smith",
  "email": "jane@example.com",
  "password": "password123",
  "password_confirmation": "password123"
}
```

**Response (201):**
```json
{
  "success": true,
  "message": "Registration successful.",
  "data": {
    "user": { "id": 1, "name": "Jane Smith", "email": "jane@example.com" },
    "app": { "api_namespace": "my-app" },
    "membership": { "role": "viewer", "status": "active" },
    "token": "1|abc123..."
  }
}
```

---

### POST /api/{app}/auth/login

**Auth required:** No  
**Rate limit:** 10/min per IP

**Request:**
```json
{
  "email": "jane@example.com",
  "password": "password123"
}
```

**Response (200):**
```json
{
  "success": true,
  "data": {
    "user": { ... },
    "app": { ... },
    "membership": { ... },
    "token": "2|xyz789..."
  }
}
```

**Errors:** `401` invalid credentials, `403` no membership or inactive membership.

---

### POST /api/{app}/auth/logout

**Auth required:** Yes (Bearer token)

Revokes the current access token.

**Response (200):**
```json
{ "success": true, "message": "Logged out successfully." }
```

---

### GET /api/{app}/auth/me

**Auth required:** Yes (Bearer token + active membership)

Returns the current user, app, and membership info.

**Response (200):**
```json
{
  "success": true,
  "data": {
    "user": { "id": 1, "name": "Jane Smith", "email": "jane@example.com" },
    "app": { "api_namespace": "my-app" },
    "membership": { "role": "viewer", "status": "active" }
  }
}
```

---

## Status / Config Endpoints

### GET /api/{app}/status

Returns app status information. Works even during maintenance mode.

**Auth required:** No  
**Rate limit:** 60/min per IP

**Response (200):**
```json
{
  "success": true,
  "data": {
    "name": "My App",
    "api_namespace": "my-app",
    "status": "active",
    "is_enabled": true,
    "maintenance": false,
    "maintenance_message": null,
    "minimum_app_version": "1.0.0",
    "latest_app_version": "1.2.0",
    "force_update": false
  }
}
```

---

### GET /api/{app}/settings

Returns public, non-encrypted app settings.

**Auth required:** No  
**Rate limit:** 60/min per IP

**Response (200):**
```json
{
  "success": true,
  "data": {
    "settings": [
      { "key": "support_email", "label": "Support Email", "value": "support@example.com", "type": "email", "group": "contact" }
    ]
  }
}
```

---

### GET /api/{app}/feature-flags

Returns public feature flags.

**Auth required:** No  
**Rate limit:** 60/min per IP

**Response (200):**
```json
{
  "success": true,
  "data": {
    "feature_flags": [
      { "key": "dark_mode", "name": "Dark Mode", "is_enabled": true, "is_active": true, "rollout_percentage": 100 }
    ]
  }
}
```

---

## Media Endpoints

### GET /api/{app}/media-collections

List enabled media collections for the app.

**Auth required:** Yes (Bearer token + active membership)

**Response (200):**
```json
{
  "success": true,
  "data": [
    { "id": 1, "slug": "avatars", "name": "Avatars" }
  ]
}
```

---

### GET /api/{app}/media-collections/{id}

**Auth required:** Yes  
Returns `404` if collection belongs to a different app.

---

### POST /api/{app}/media

Upload a media file.

**Auth required:** Yes  
**Rate limit:** 10/min per user/IP  
**Content-Type:** `multipart/form-data`

**Request:**
```
file        (required) Max 10 MB. Allowed: jpeg, png, webp, gif, pdf, txt
visibility  (optional) public | private | internal  — default: private
collection_id / collection_slug (optional)
title, alt_text, description, metadata (optional)
```

**Response (201):**
```json
{
  "success": true,
  "data": {
    "id": 5,
    "uuid": "...",
    "original_name": "photo.jpg",
    "mime_type": "image/jpeg",
    "size_bytes": 204800,
    "visibility": "private",
    "url": null
  }
}
```

---

### GET /api/{app}/media

List media items (paginated, 50 per page).

**Auth required:** Yes

Optional query params: `collection`, `visibility`, `mime_type`, `archived=true`

---

### GET /api/{app}/media/{id}

Get metadata for a single media item.

**Auth required:** No for `public` media; Yes (Bearer + membership) for `private`/`internal`

Returns `404` if media is from a different app or is archived.

---

### GET /api/{app}/media/{id}/download

Download a media file.

**Auth required:** No for `public`; Yes for `private`/`internal`

---

### PATCH /api/{app}/media/{id}

Update media metadata.

**Auth required:** Yes

**Request fields (all optional):** `title`, `alt_text`, `description`, `visibility`, `metadata`, `media_collection_id`

---

### DELETE /api/{app}/media/{id}

Archives the media item (soft-archive, not permanent deletion).

**Auth required:** Yes

---

## Device Endpoints

### POST /api/{app}/devices/register

Register a new device or re-register an existing device by `external_id`.

**Auth required:** Yes  
**Rate limit:** 30/min per user/IP

**Request:**
```json
{
  "external_id": "device-abc-123",
  "device_type_key": "sensor",
  "name": "My Device",
  "platform": "linux",
  "os_version": "5.15",
  "app_version": "1.0.0",
  "model": "RaspberryPi 4",
  "metadata": {}
}
```

**Response (201):**
```json
{
  "success": true,
  "data": { "uuid": "...", "external_id": "device-abc-123", "status": "active" }
}
```

---

### POST /api/{app}/devices/check-in

Report device health and telemetry.

**Auth required:** Yes  
**Rate limit:** 30/min per user/IP

Identify device by `uuid` or `external_id`.

---

### GET /api/{app}/devices/me

Get the current device info (by `uuid` or `external_id` query param).

**Auth required:** Yes

---

### PATCH /api/{app}/devices/me

Update device metadata.

**Auth required:** Yes

---

## Dynamic Entity Endpoints

Dynamic entities are configured per-app in the admin. Each entity has an `api_path`.

### GET /api/{app}/entities

List enabled entities.

**Auth required:** No (returns only public entities); Yes (returns all enabled entities)  
**Rate limit:** 60/min

---

### GET /api/{app}/entities/{entity}/schema

Get entity definition and field schema.

**Auth required:** No for public entity; Yes for private entity  
**Rate limit:** 60/min

**Response:**
```json
{
  "success": true,
  "data": {
    "entity": { "name": "Articles", "api_path": "articles" },
    "fields": [
      { "key": "title", "label": "Title", "type": "string", "is_required": true }
    ]
  }
}
```

---

### GET /api/{app}/entities/{entity}

List records (paginated, 25 per page).

**Auth required:** No for public entity; Yes for private  
**Rate limit:** 60/min

Optional: `search=...`, filterable field params.

**Response:**
```json
{
  "success": true,
  "data": [ { "uuid": "...", "data": { "title": "Hello" } } ],
  "meta": { "current_page": 1, "last_page": 1, "per_page": 25, "total": 5 }
}
```

---

### GET /api/{app}/entities/{entity}/{uuid}

Get a single record by UUID.

**Auth required:** No for public entity; Yes for private

---

### POST /api/{app}/entities/{entity}

Create a new record.

**Auth required:** Yes  
**Rate limit:** 30/min

Fields must match the entity's field definitions. Required fields are enforced. `media_id` fields validate that the referenced media item exists in the same app and is not archived.

**Response (201):**
```json
{
  "success": true,
  "data": { "uuid": "...", "data": { "title": "New Article" }, "status": "published" }
}
```

---

### PATCH /api/{app}/entities/{entity}/{uuid}

Update a record.

**Auth required:** Yes  
**Rate limit:** 30/min

Partial updates are supported — only send fields you wish to update.

---

### DELETE /api/{app}/entities/{entity}/{uuid}

Archive a record (sets status to `archived`, not permanent deletion).

**Auth required:** Yes  
**Rate limit:** 30/min

---

## Error Codes

| Code                | Status | Meaning                              |
|---------------------|--------|--------------------------------------|
| `APP_DISABLED`      | 403    | App is disabled                      |
| `APP_INACTIVE`      | 403    | App is not currently active          |
| `APP_MAINTENANCE`   | 503    | App is in maintenance mode           |
| `APP_ARCHIVED`      | 410    | App has been archived                |
| `MEMBERSHIP_INACTIVE` | 403  | User membership is not active        |

---

## Security Notes

- All tokens are Laravel Sanctum personal access tokens.
- Tokens are per-user and per-app-namespace.
- Private and internal media requires authentication + active membership.
- Cross-app resource access returns `404` (not `403`) to avoid leaking existence.
- Raw API keys are shown only once at creation time and cannot be recovered.
- `key_hash` values are never returned by the API.
