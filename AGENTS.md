# API Studio — Agent Reference

## What is API Studio?

API Studio is a **standalone** Laravel + Filament backend platform for managing app-scoped APIs, authentication, users, apps, app keys, settings, feature flags, media, devices, API logs, and dynamic data models.

**It is NOT a personal portfolio website.** It is an independent SaaS-style platform that can be used by any project or client to manage their backend APIs through a central admin dashboard.

---

## Technology Stack

| Package | Version |
|---|---|
| PHP | 8.3 |
| Laravel | v13 |
| MySQL | 8.x |
| Filament | v4 |
| Livewire | v3 |
| Tailwind CSS | v4 |
| Laravel Sanctum | v4 |
| Spatie Laravel Permission | v8 |
| Laravel Telescope | v5 |
| Laravel Boost | v2 (dev) |
| Laravel Pail | v1 (dev) |
| Laravel Pint | v1 (dev) |
| Pest | v4 (dev) |
| PHPUnit | v12 (dev) |

---

## Development Rules

### General

- Follow existing code conventions in the project. Check sibling files before writing new code.
- Use descriptive names: `isRegisteredForDiscounts`, not `discount()`.
- Do not introduce packages without approval. See **Package Installation Rules** below.
- Stick to existing directory structure. Do not create new base folders without approval.
- Do not create documentation files unless explicitly requested.

### PHP

- Use PHP 8.3 features: constructor property promotion, enums, readonly properties, attributes.
- Use explicit return types and parameter type hints on all methods.
- Use `#[Fillable]` / `#[Hidden]` model attributes (Laravel 13 style).
- Use TitleCase for enum keys: `Active`, `Suspended`, `PendingReview`.
- Prefer PHPDoc blocks over inline comments.
- Always use curly braces for control structures.

### Artisan

- Use `php artisan make:` commands to create files (models, migrations, controllers, etc.).
- Pass `--no-interaction` to all Artisan commands.
- Run `vendor/bin/pint --dirty --format agent` after modifying any PHP file.

### Testing

- Write Pest feature tests by default. Use `php artisan make:test --pest {Name}Test`.
- Unit tests use `--unit` flag.
- Use model factories for test data — check for existing states before adding custom setup.
- Do not delete tests without approval.
- Run: `php artisan test --compact`.

---

## Admin UI Rules (Filament)

- **All admin UI must be built with Filament.** No native Blade admin pages.
- Do not create custom React/Vue/Svelte frontends for admin screens.
- Use Filament Resources, Pages, Widgets, Tables, Forms, Actions, Filters, and Relation Managers.
- Filament panel is at `/admin` (AdminPanelProvider).
- Filament admin users are created via `php artisan make:filament-user`.

---

## Security Rules

- Never log sensitive data (passwords, tokens, secrets) — use redacted/safe logging patterns.
- All API routes must be protected by Sanctum unless explicitly marked as public.
- Use Spatie Permission for RBAC (`HasRoles` trait on User model).
- App-scoped access control: a user's permissions and roles are always scoped to a specific app.
- Use `php artisan make:policy` for authorization logic.
- Do not expose internal error details in API responses.

---

## App-Scoped Architecture Rules

API Studio supports multiple apps. Every entity that belongs to an app must be scoped:

- App-specific keys, settings, feature flags, roles, and API logs are always linked to a `studio_app`.
- Users belong to apps via a membership table (not directly).
- API routes are namespaced per app (e.g., `/api/v1/{app_slug}/...`).
- Never mix app-scoped data across apps.

---

## Package Installation Rules

Before installing any new package:

1. **State why it is needed** — what specific problem it solves.
2. **Name which module requires it** — be specific (e.g., "Media Core module").
3. **Confirm Laravel/Filament cannot already solve it** — check native solutions first.
4. **Decide timing** — install now or defer to the phase that needs it?

Install packages as `require-dev` when they are only needed for development/testing.

---

## Project Phases

### Phase 0 — Foundation (Complete)
- Laravel project created
- MySQL connected
- Migrations run
- Pest installed
- Filament installed and accessible
- Sanctum installed
- Spatie Permission installed
- Telescope installed (local only)
- Laravel Boost installed

### Phase 1 — Core Platform Foundation (Next)
- `studio_apps` table and model
- `app_modules` table and model
- `app_keys` table and model
- Filament Resources for App, Module, AppKey
- Basic RBAC wiring (HasRoles on User)
- App-scoped access middleware skeleton

### Phase 2 — Auth & User Management
- Register / Login / Logout / Me API endpoints (Sanctum)
- App-to-user membership
- App-specific roles and permissions
- Sanctum token scoped to app

### Phase 3 — App Settings & Feature Flags
- App settings (key/value per app)
- Feature flags
- Maintenance mode
- Minimum app version
- Support/contact settings

### Phase 4 — API Logging
- API request log model and table
- Safe/redacted logging middleware
- Filament log viewer

### Phase 5 — Media Core
- Media upload and management
- Storage driver configuration
- Filament media resource

### Phase 6 — Device Registry
- Device check-in endpoint
- Device model and status management
- Filament device resource

### Phase 7 — Dynamic API / Headless CMS
- Dynamic content models (runtime-defined)
- App-scoped API namespace for dynamic data
- Filament dynamic schema builder

### Future Modules (not yet planned)
- Public developer portal
- Client SaaS tenants
- Subscriptions and payments
- Custom domains
- Client SMTP
- Plugin marketplace
- No-code workflow engine
- Dynamic SQL / table creation
- High-volume telemetry
- Robotics command system

---

## Definition of Done — Phase 0

- [x] Laravel 13 project created with PHP 8.3
- [x] `.env` configured with MySQL connection
- [x] All baseline migrations run (users, cache, jobs, personal_access_tokens, permissions, telescope)
- [x] Pest installed and default tests pass
- [x] Laravel Boost installed and active (MCP server)
- [x] Filament v4 installed with AdminPanelProvider at `/admin`
- [x] At least one Filament admin user exists
- [x] Sanctum installed with personal_access_tokens table
- [x] Spatie Permission installed with permission tables
- [x] Telescope installed (local dev only, TelescopeServiceProvider registered)
- [x] No unnecessary packages installed
- [x] Project runs locally without errors
