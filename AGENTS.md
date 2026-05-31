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

===

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

The Laravel Boost guidelines are specifically curated by Laravel maintainers for this application. These guidelines should be followed closely to ensure the best experience when building Laravel applications.

## Foundational Context

This application is a Laravel application and its main Laravel ecosystems package & versions are below. You are an expert with them all. Ensure you abide by these specific packages & versions.

- php - 8.3
- filament/filament (FILAMENT) - v4
- laravel/framework (LARAVEL) - v13
- laravel/prompts (PROMPTS) - v0
- laravel/sanctum (SANCTUM) - v4
- livewire/livewire (LIVEWIRE) - v3
- laravel/boost (BOOST) - v2
- laravel/mcp (MCP) - v0
- laravel/pail (PAIL) - v1
- laravel/pint (PINT) - v1
- laravel/telescope (TELESCOPE) - v5
- pestphp/pest (PEST) - v4
- phpunit/phpunit (PHPUNIT) - v12
- tailwindcss (TAILWINDCSS) - v4

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain—don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If the user doesn't see a frontend change reflected in the UI, it could mean they need to run `npm run build`, `npm run dev`, or `composer run dev`. Ask them.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

## Replies

- Be concise in your explanations - focus on what's important rather than explaining obvious details.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Always use `search-docs` before making code changes. Do not skip this step. It returns version-specific docs based on installed packages automatically.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Follow existing application Enum naming conventions.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.

=== tests rules ===

# Test Enforcement

- Every change must be programmatically tested. Write a new test or update an existing test, then run the affected tests to make sure they pass.
- Run the minimum number of tests needed to ensure code quality and speed. Use `php artisan test --compact` with a specific filename or filter.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

## Vite Error

- If you receive an "Illuminate\Foundation\ViteException: Unable to locate file in Vite manifest" error, you can run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== pest/core rules ===

## Pest

- This project uses Pest for testing. Create tests: `php artisan make:test --pest {name}`.
- The `{name}` argument should not include the test suite directory. Use `php artisan make:test --pest SomeFeatureTest` instead of `php artisan make:test --pest Feature/SomeFeatureTest`.
- Run tests: `php artisan test --compact` or filter: `php artisan test --compact --filter=testName`.
- Do NOT delete tests without approval.

</laravel-boost-guidelines>
