# API Studio — Phase 10A: Current Flow Audit & UX Redesign Plan

**Date:** 2026-05-31  
**Phase:** 10A — Current Application Flow Audit & UX Redesign Plan  
**Status:** Audit only — no code changes made

---

## 1. Executive Summary

API Studio is technically complete through Phase 9. All core backend capabilities are built and tested (408 tests passing). However, the product is not yet productized — it currently reads as a set of database admin screens rather than a guided API creation tool.

A new user logging in today lands on a generic Filament dashboard. They see nine navigation groups, twenty+ menu items, and no guidance on where to start. There is no wizard, no readiness indicator, no endpoint preview, and no test console. Terms like "Studio Apps," "App Modules," and "App Memberships" require prior knowledge. The relationship between all the resources is invisible unless the user already understands the full mental model.

The main answer to the phase question — **"Can a new user create, configure, test, and manage an API without external explanation?"** — is **no**.

This document maps the current state, identifies every friction point, and proposes the UX architecture for Phases 10B through 10F.

---

## 2. Current App Inventory

### Navigation Group: Platform

| Resource | Label | Used For | Who Uses It | Beginner-Friendly | Essential to Main Flow | UX Type |
|---|---|---|---|---|---|---|
| StudioAppResource | Studio Apps | Create and manage API apps | Developer, Admin | No — "Studio App" is opaque | Yes — this is the root object | Raw CRUD |
| AppModuleResource | App Modules | Enable/disable feature modules per app | Developer | No — unclear what modules do | Yes — gates API features | Raw CRUD |
| AppKeyResource | App Keys | Create API keys for server-to-server access | Developer | Somewhat | Yes | Raw CRUD |

**First-time confusion:** A user creating their first API app sees "Studio Apps" and does not know this is the primary entry point. After creating an app, the user then goes to "App Modules" and creates a module, but nothing tells them what happens when they enable `dynamic_api` versus `auth` — there is no explanation of the module system's effect.

---

### Navigation Group: Access

| Resource | Label | Used For | Who Uses It | Beginner-Friendly | Essential | UX Type |
|---|---|---|---|---|---|---|
| UserResource | Users | Platform user accounts | Admin | Yes | For auth module apps | Raw CRUD |
| AppUserMembershipResource | App Memberships | Link users to apps with roles | Admin, Developer | No — unclear cross-app context | Yes, for auth | Raw CRUD |

**First-time confusion:** "App Memberships" is a global list of all user-app relationships across all apps. A new user cannot tell which app a membership belongs to without reading the table. "App Memberships" sounds like something an end-user manages, not an admin building an API.

---

### Navigation Group: Configuration

| Resource | Label | Used For | Who Uses It | Beginner-Friendly | Essential | UX Type |
|---|---|---|---|---|---|---|
| AppSettingResource | App Settings | Key-value runtime config exposed via `/api/{app}/settings` | Developer | Partially | For apps needing config | Raw CRUD |
| FeatureFlagResource | Feature Flags | Boolean flags exposed via `/api/{app}/feature-flags` | Developer | Partially | For apps using feature toggles | Raw CRUD |

**First-time confusion:** Settings require specifying `type`, `group`, `sort_order`, `is_public`, `is_encrypted`, and a value as raw JSON. A new user does not know that `value` must be stored as JSON-encoded string (e.g., `"hello"` for a string, `42` for a number). The helper text warns of this, but it's easy to miss. Also: why is "Settings" under "Configuration" when the whole product IS configuration?

---

### Navigation Group: Observability

| Resource | Label | Used For | Who Uses It | Beginner-Friendly | Essential | UX Type |
|---|---|---|---|---|---|---|
| ApiRequestLogResource | API Request Logs | View logged API requests, responses, errors | Operator, Developer | Somewhat | For debugging | Read-only + detail view |

**Strengths:** The log detail view is good — it shows method, path, status code (colour-coded), duration, IP, and collapsible request/response payload panels. This is the most "product-like" screen in the current app.

**Friction:** The log list is flat across all apps — there is no per-app filtered view by default. A developer debugging their specific app has to filter manually.

---

### Navigation Group: Media

| Resource | Label | Used For | Who Uses It | Beginner-Friendly | Essential | UX Type |
|---|---|---|---|---|---|---|
| MediaCollectionResource | Collections | Define media buckets (avatars, documents, etc.) | Developer | Partially | For apps using media module | Raw CRUD |
| MediaItemResource | Media Items | View/manage uploaded files | Developer, Operator | Partially | For apps using media module | Raw CRUD |

**First-time confusion:** A user must understand that Collections are groupings, and MediaItems are actual files uploaded via the API. Collections are created in the admin; items are uploaded via the API. This distinction is invisible in the UI. Also: Media Items has no upload UI in the admin — you cannot upload files from the admin panel, only view them.

---

### Navigation Group: Devices

| Resource | Label | Used For | Who Uses It | Beginner-Friendly | Essential | UX Type |
|---|---|---|---|---|---|---|
| DeviceTypeResource | Device Types | Define device categories (sensor, kiosk, etc.) | Developer | Partial | For apps using devices module | Raw CRUD |
| DeviceResource | Devices | View registered devices | Operator | Partial | For IoT/kiosk apps | Read-heavy |
| DeviceCheckInResource | Device Check-ins | View device health reports | Operator | Partial | For monitoring | Read-only |

**First-time confusion:** Device Types must be created before devices can register. This prerequisite is not communicated. A developer building a visitor management SaaS who registers a kiosk via the API before creating a Device Type will get an error with no admin-side hint about why.

---

### Navigation Group: Dynamic API

| Resource | Label | Used For | Who Uses It | Beginner-Friendly | Essential | UX Type |
|---|---|---|---|---|---|---|
| DynamicEntityResource | Entities | Define data models (visitors, articles, etc.) | Developer | No | Core of the headless CMS | Raw CRUD |
| DynamicFieldResource | Fields | Define fields on entities | Developer | No | Core of the headless CMS | Raw CRUD |
| DynamicRecordResource | Records | Browse/edit data stored via the dynamic API | Operator | No | For content management | Raw CRUD |

**First-time confusion:** "Entities" and "Fields" are developer-facing database terms. Non-technical stakeholders will not recognise them. The flow of creating an entity and then adding fields is not guided — the Fields resource is a flat list, requiring the user to pick the entity from a dropdown. The connection between "I created an Entity called `visitors` with these fields" and "now I have a REST API at `/api/my-app/entities/visitors`" is completely invisible.

**Critical missing piece:** There is no endpoint preview anywhere. After creating a DynamicEntity with `api_path = "visitors"`, the user has no way to see the full URL from the admin panel.

---

### Navigation Group: SaaS / Clients

| Resource | Label | Used For | Who Uses It | Beginner-Friendly | Essential | UX Type |
|---|---|---|---|---|---|---|
| ClientAccountResource | Client Accounts | Organizations that own apps | SaaS owner | No | For multi-tenant use | Raw CRUD |
| ClientUserMembershipResource | Client Members | Users with org-level access | Admin | No | For org management | Raw CRUD |
| SubscriptionPlanResource | Subscription Plans | Plan catalog | Admin | No | For billing foundation | Raw CRUD |
| ClientSubscriptionResource | Client Subscriptions | Per-org subscription records | Admin | No | For billing foundation | Raw CRUD |
| ClientDomainResource | Client Domains | Custom domain records | Admin | No | For future routing | Raw CRUD |
| ClientSmtpConfigResource | SMTP Configs | Per-org SMTP settings | Admin | No | For future email | Raw CRUD |

**First-time confusion:** This entire section is invisible to a developer building a simple API app (no client account required). A solo developer creating their first Studio App will wonder why there is a whole "SaaS / Clients" section. The distinction between `ClientUserMembership` (org-level) and `AppUserMembership` (app-level) is documented in the Phase 9 docs but is not explained anywhere in the admin UI.

---

## 3. Current Navigation Map

```
Admin Panel
├── Platform
│   ├── Studio Apps          ← Root object
│   ├── App Modules          ← Enablement flags
│   └── App Keys             ← Auth keys
├── Access
│   ├── Users                ← Platform users
│   └── App Memberships      ← App-user linking
├── Configuration
│   ├── App Settings         ← Runtime config
│   └── Feature Flags        ← Feature toggles
├── Observability
│   └── API Request Logs     ← Request history
├── Media
│   ├── Collections          ← Media buckets
│   └── Media Items          ← Uploaded files
├── Devices
│   ├── Device Types         ← Device categories
│   ├── Devices              ← Registered devices
│   └── Device Check-ins     ← Health reports
├── Dynamic API
│   ├── Entities             ← Data models
│   ├── Fields               ← Field definitions
│   └── Records              ← Data rows
└── SaaS / Clients
    ├── Client Accounts      ← Tenant orgs
    ├── Client Members       ← Org-level users
    ├── Subscription Plans   ← Plan catalog
    ├── Client Subscriptions ← Per-org billing records
    ├── Client Domains       ← Custom domains
    └── SMTP Configs         ← Email config
```

**Total navigation items: 20 resources across 9 groups**

The StudioApp view page consolidates everything via 12 relation manager tabs (Modules, Keys, Memberships, Settings, Feature Flags, Collections, Media Items, Device Types, Devices, Device Check-ins, Entities, Records). This is the closest the current UI gets to an app workspace — but it is overwhelming and has no guidance.

---

## 4. Current User Journey Maps

### Journey 1: Create a new API app from scratch

**Current steps:**
1. Navigate to Platform → Studio Apps
2. Click "New Studio App"
3. Fill in: name, slug, API namespace, status, is_enabled, optional client account
4. Save

**Required prior knowledge:** What is a slug? What is an API namespace? What does the namespace determine? (It sets the URL path: `/api/{namespace}/...`)

**Missing guidance:** No hint that the namespace becomes the URL. No "what happens next" after creation.

**Friction:** Status defaults to `Active` — a new app is immediately live before any configuration. There is no "draft" or "setup" mode.

**Success state:** Unclear. A success toast appears, but the user does not know if their app is working yet.

**Next step:** Invisible. Nothing says "now add modules" or "now create a key."

---

### Journey 2: Enable modules for the app

**Current steps:**
1. Navigate to Platform → App Modules
2. Click "New App Module"
3. Select Studio App from dropdown, select module_key, fill in name, toggle is_enabled
4. Save
5. Repeat for each module needed

OR (better path via relation manager):
1. Navigate to Studio App → View record
2. Click "App Modules" tab
3. Create module from within the tab

**Required prior knowledge:** What modules exist (`auth`, `settings`, `feature_flags`, `media`, `devices`, `dynamic_api`, `observability`)? What does each one do? What endpoints does enabling `auth` expose?

**Missing guidance:** No description of what each module enables. No indication of whether a module is "required" before using related features. No confirmation that enabling `dynamic_api` makes entity endpoints available.

**Friction:** The `name` field is separate from `module_key` — confusing. A user might name the module differently from the key. The `module_key` is a developer identifier; `name` is redundant for this use case.

**Risk of wrong order:** A user could create DynamicEntities before enabling the `dynamic_api` module, then wonder why the API returns 404.

---

### Journey 3: Create app access/auth for users

**Current steps (admin creates a membership):**
1. Navigate to Access → App Memberships
2. Click "New App Membership"
3. Select Studio App, select User, set role and status
4. Save

OR via API (user self-registers):
- `POST /api/{app}/auth/register`

**Required prior knowledge:** The difference between admin-created memberships and self-registration via API. That `auth` module must be enabled for API registration to work.

**Friction:** If `auth` module is not enabled, API registration fails — but there is no warning in the admin about this dependency.

---

### Journey 4: Create app settings and feature flags

**Current steps (Settings):**
1. Navigate to Configuration → App Settings
2. Create setting: select app, enter key, label, type, value (as JSON), visibility flags, group, sort order
3. Save

**Friction:** The `value` field is a Textarea and says "Store as JSON — e.g. `"hello"` for string." A non-developer user can easily enter `hello` instead of `"hello"` and break the JSON parsing.

**Journey 4B (Feature Flags):**
1. Navigate to Configuration → Feature Flags
2. Create flag: select app, enter key, name, is_enabled, rollout_percentage, is_public
3. Save

**Friction:** `rollout_percentage` is visible but there is no explanation of what partial rollout means or how it is evaluated.

---

### Journey 5: Create a dynamic API entity

**Current steps:**
1. Navigate to Dynamic API → Entities
2. Create entity: select app, enter name, slug, api_path, description
3. Configure access control: is_enabled, is_public, CRUD toggles
4. Save

**Required prior knowledge:** The difference between `slug` and `api_path`. (The slug is the internal ID; the api_path becomes `/api/{app}/entities/{api_path}`.)

**Friction:** Both `slug` and `api_path` exist as separate fields. The distinction is explained only in the helper text and is easy to confuse. The resulting endpoint URL is never shown.

---

### Journey 6: Add fields to a dynamic API entity

**Current steps:**
1. Navigate to Dynamic API → Fields
2. Create field: select entity from dropdown, enter key, label, type, sort_order
3. Configure flags: required, unique, searchable, filterable
4. Optionally add: options (JSON), default_value (JSON), validation_rules (JSON), metadata (JSON)
5. Save
6. Repeat for each field

OR via relation manager on the DynamicEntity view page.

**Required prior knowledge:** Field types available (`string`, `text`, `integer`, `boolean`, `datetime`, `media_id`, etc.). JSON format for options and defaults.

**Friction:** The `options`, `default_value`, `validation_rules`, and `metadata` fields are all raw JSON Textareas. A non-developer creating a form with enum options must know to write `["red","blue","green"]`. No helper, no UI for adding options interactively.

---

### Journey 7: Test generated API endpoints

**Current steps:** None exist in the admin.

The user must:
1. Know their API namespace
2. Know the full URL pattern: `/api/{namespace}/entities/{api_path}`
3. Use curl, Postman, or another tool externally
4. Authenticate with a Bearer token (obtained by hitting `/api/{namespace}/auth/login`)

**Missing guidance:** No endpoint preview. No curl generator. No test console. The API routes doc exists at `docs/api-studio-api-routes.md` but is not linked from the admin.

**This is the single largest missing piece in the product UX.**

---

### Journey 8: Upload and use media

**Current steps:**
1. Navigate to Media → Collections, create a collection for the app
2. Use the API: `POST /api/{namespace}/media` with Bearer token + multipart form
3. Navigate to Media → Media Items to view uploaded files

**Friction:** There is no admin upload UI. Files can only be uploaded via API. A developer setting up demo content for their app cannot upload test files from the admin panel.

---

### Journey 9: Register and check in a device

**Current steps:**
1. Navigate to Devices → Device Types, create a type (e.g., `kiosk`)
2. Use the API: `POST /api/{namespace}/devices/register` with Bearer token
3. Navigate to Devices → Devices to view registered devices
4. Navigate to Devices → Device Check-ins to view telemetry

**Friction:** Device Types must exist before devices can register. This is a hidden prerequisite with no admin-side warning if the type is missing.

---

### Journey 10: View logs / debug failed API requests

**Current steps:**
1. Navigate to Observability → API Request Logs
2. Filter by app, method, status code, or path
3. Click a record to view the full detail (request/response payload, error message, duration)

**This is one of the better journeys.** The log detail view is genuinely useful and well-structured.

**Friction:** The log list defaults to showing all apps. A developer must manually filter to their app on every visit. There is no "logs for this app" shortcut from the Studio App view (the DeviceCheckIns relation manager exists on the StudioApp view, but API Request Logs do not appear there).

---

### Journey 11: Create a client account and attach apps

**Current steps:**
1. Navigate to SaaS / Clients → Client Accounts
2. Create client account: name, slug, legal name, status, contact info
3. Navigate to SaaS / Clients → Client Members, add users to the org
4. Navigate to Platform → Studio Apps, edit an app, set client_account_id to the new account

OR via the ClientAccount view page, use the StudioApps relation manager tab.

**Required prior knowledge:** That client accounts are org-level containers, and that a studio app's `client_account_id` links the app to the org. That `ClientUserMembership` does NOT grant app-level API access — that still requires `AppUserMembership`.

**Missing guidance:** This critical distinction (org access ≠ app API access) is documented in the Phase 9 docs but is completely invisible in the admin UI.

---

## 5. UX Problems

### 5.1 Clarity

- **Dashboard is generic.** Default Filament widgets (account info, Filament version). No product context, no summary of apps, no health status, no call to action.
- **"Studio Apps" label** does not communicate that this is where API products are created and managed.
- **Module system is opaque.** Enabling a module produces no visible feedback about what API capabilities are now active.
- **Endpoint URLs are never shown.** The most important output of the whole product — a working REST API URL — is never surfaced in the admin.

### 5.2 Orientation

- **No breadcrumbs linking resources to their parent app.** A user in the Fields list has no visual indication of which app or entity they are working in.
- **No app-centric workspace.** After selecting an app, the user must scatter across 9 navigation groups to manage it. The StudioApp view's 12-tab relation manager is the closest thing, but is overwhelming.
- **No "you are here in the flow" indicator.** Nothing tells the user if they are in a setup phase, a configured state, or a live state.

### 5.3 Progressive Disclosure

- **Advanced fields shown by default.** The AppSetting form shows `type`, `group`, `sort_order`, `is_public`, `is_encrypted`, and a JSON value field simultaneously. Most users need only `key`, `label`, and `value`.
- **DynamicField form** shows `options`, `default_value`, `validation_rules`, `metadata` as raw JSON textareas by default. These are advanced fields that most users won't use for basic field types.
- **Metadata fields** appear on almost every resource. For beginners, this adds noise.
- **SaaS / Clients section** is fully visible to all admin users, even those who will never use multi-tenancy.

### 5.4 Task-First Design

- Every screen is organized around the database model, not the user's goal.
- A user's goal is "add a name field to my visitors entity." The current path is: navigate to Dynamic API → Fields → New Field → select entity from dropdown → fill in form. The goal should be reachable from within the entity.
- **There is no guided "create an API app" flow.** The product requires the user to discover the correct order of operations independently.

### 5.5 Guided Setup

- **No wizard.** Creating a working API requires: Studio App → Modules → App Key → Entities → Fields. This sequence is completely undiscovered by new users.
- **No empty state guidance.** Empty tables say nothing. A new user with an empty Studio Apps list sees "No studio apps found" with only a generic "Create" button. There is no explanation of what a Studio App is or what creating one will give you.
- **No onboarding flow.** No first-time user experience.

### 5.6 Feedback

- **No readiness indicator.** A Studio App can exist with no modules, no keys, no entities — fully incomplete — and the admin shows it as valid.
- **No "live" state.** The product cannot tell the user whether their API is actually working.
- **No endpoint status.** After creating an entity, there is no confirmation that the endpoint is live and accessible.
- **Module enable/disable has no effect preview.** Toggling `is_enabled` on a module produces no feedback about what changes.

### 5.7 Error Prevention

- **Apps default to `Active` status with `is_enabled: true` immediately.** A new, unconfigured app is instantly accessible via the API with a 200 response on `/status`.
- **No prerequisite enforcement.** The UI allows creating fields before enabling `dynamic_api`, devices before creating device types, etc.
- **JSON value fields** invite entry errors (e.g., `hello` instead of `"hello"` for strings).
- **Module `name` field** is separate from `module_key`, allowing naming inconsistencies.

### 5.8 Information Architecture

- **9 navigation groups** is too many for a focused task. A user building an API must context-switch across Platform, Configuration, Dynamic API, and possibly Media and Devices — all for one app.
- **Flat global lists** (App Modules, App Keys, App Settings, Feature Flags, Fields, Records) exist alongside the StudioApp relation managers. This creates two ways to do the same thing and increases cognitive load.
- **SaaS / Clients** has 6 nav items — more than any other group — but serves a secondary use case (multi-tenancy) that most developers won't use immediately.

### 5.9 Terminology

| Current Label | Problem | Suggested Label |
|---|---|---|
| Studio Apps | "Studio" is brand-internal; doesn't explain function | API Apps |
| App Modules | Opaque; "module" implies code plugin | Features / Enabled Features |
| App Keys | Acceptable but could be more precise | API Keys |
| App Memberships | Cross-app list with no app context | App Access |
| Collections | Too generic (conflicts with "media collection" mental model) | Media Collections |
| Media Items | Fine | Uploaded Files |
| Entities | Database term; not product language | API Models / Data Models |
| Fields | Fine in context | Fields |
| Records | Fine in context | Data Records |
| Client Accounts | Fine | Organizations / Clients |
| Client Members | Fine | Organization Members |
| API Request Logs | Accurate but verbose | API Logs |
| Device Check-ins | Fine | Device Check-ins |
| SMTP Configs | Fine, but niche | Email Config |

### 5.10 Learnability

A developer would likely need **30+ minutes** to understand the full system without documentation:
- Understanding the namespace → URL relationship
- Understanding that modules gate API features
- Understanding that AppUserMembership ≠ ClientUserMembership
- Understanding the dynamic entity → field → record → API hierarchy
- Understanding that device types must exist before devices can register
- Understanding the difference between slug and api_path on DynamicEntity

---

## 6. Confusing Screens / Terms Summary

1. **Studio Apps list** — no context that this is "your APIs"
2. **App Modules create form** — `name` field alongside `module_key` creates confusion; no explanation of what each module unlocks
3. **App Settings value field** — raw JSON textarea with no guided input
4. **Dynamic Entity form** — `slug` vs `api_path` distinction is non-obvious
5. **Dynamic Fields form** — raw JSON for options/defaults/validation
6. **App Memberships list** — flat cross-app view, no app column default
7. **Client User Memberships vs App User Memberships** — completely separate concepts with similar names
8. **SaaS / Clients section** — 6 items, most unneeded until multi-tenancy is required
9. **Dashboard** — completely generic, no product orientation

---

## 7. Missing Guided Flows

The following flows do not exist and must be built:

1. **"Create my first API" wizard** — guided setup from app creation to first working endpoint
2. **Per-app workspace** — single page showing everything about one app, with contextual navigation
3. **Endpoint preview panel** — show generated URLs for any configured app/entity
4. **Readiness checklist** — surface what is missing before an app can be used
5. **API test console** — simple curl/browser-based test within the admin
6. **Empty state guidance** — explain each feature in context when no records exist
7. **Module dependency hints** — warn when a feature is used without its module enabled

---

## 8. Recommended Future Navigation

Proposed simplified navigation:

```
Admin Panel
├── Dashboard                    ← App health, recent logs, quick actions
│
├── My API Apps                  ← Renamed from "Studio Apps" (primary entry point)
│
├── [Per-App Workspace]          ← Contextual when an app is selected:
│   ├── Overview                 ← App health, readiness checklist, endpoint preview
│   ├── Features                 ← Enabled modules (renamed from "App Modules")
│   ├── API Keys                 ← App keys
│   ├── App Access               ← App user memberships
│   ├── Settings                 ← App settings
│   ├── Feature Flags            ← Feature flags
│   ├── Data Models              ← Dynamic entities + fields combined
│   ├── Data Records             ← Dynamic records
│   ├── Media                    ← Collections + items combined
│   ├── Devices                  ← Device types + devices + check-ins
│   └── API Logs                 ← Filtered to this app
│
├── Platform                     ← Secondary / admin tools
│   ├── All Users                ← Platform user accounts
│   └── All API Logs             ← Global log view
│
└── SaaS / Clients               ← Collapsible; for multi-tenant use only
    ├── Organizations            ← Client accounts
    ├── Organization Members     ← Client user memberships
    ├── Subscription Plans       ← Plan catalog
    ├── Subscriptions            ← Per-org subscription records
    ├── Domains                  ← Custom domain records
    └── Email Config             ← SMTP configs
```

---

## 9. Recommended Dashboard

The dashboard should be the first screen a user sees when they log in, and should answer three questions:

1. **What do I have?** — Count of API apps, total requests today, active devices
2. **What needs attention?** — Incomplete apps, recent errors, failed requests
3. **What should I do next?** — Call-to-action to create an app, or to continue setup

**Proposed dashboard widgets:**
- App count + status summary (active, maintenance, disabled)
- Recent API requests with error rate
- Apps with readiness warnings (incomplete setup)
- Quick shortcut: "Create New API App"
- Recent log entries for the last 24 hours

---

## 10. Recommended Create API Wizard

A multi-step wizard should replace the bare "Create Studio App" form. Proposed steps:

**Step 1 — Name your API App**
- App name (slug auto-generated)
- Short description
- Optional: link to client account

**Step 2 — Choose Features**
- Visual module selector with descriptions:
  - Auth — "Let users register and log in to your app"
  - Settings — "Store runtime configuration returned by your API"
  - Feature Flags — "Control which features are active per user/rollout"
  - Media — "Accept file uploads and serve media"
  - Devices — "Register and track physical devices"
  - Dynamic API — "Create custom data models with a REST API"
  - Observability — "Log and analyze all API requests"

**Step 3 — Create your first API Key** (optional but guided)
- Key name
- Shows the raw key once and warns it cannot be recovered

**Step 4 — Review & Activate**
- Summary of app name, namespace URL, enabled features
- "Your API is ready at: /api/your-namespace/"
- Links to next steps: Add a Data Model, Add Settings, Test your API

---

## 11. Recommended App Workspace

After selecting an app, the user should see a dedicated workspace. The workspace should include:

**App Header:**
- App name, status badge (active / maintenance / disabled)
- API base URL: `https://your-domain/api/{namespace}/`
- Quick action: Edit, Activate/Deactivate, View Logs

**Readiness Checklist (inline):**
- [ ] App is active and enabled
- [ ] At least one API key created
- [ ] At least one module enabled
- [ ] (If dynamic_api enabled) At least one entity with fields
- [ ] (If auth enabled) At least one user membership

**Stats (last 7 days):**
- Total requests, success rate, avg latency, errors

**Contextual tabs:**
- Overview | Features | API Keys | Access | Settings | Flags | Data Models | Media | Devices | Logs

---

## 12. Recommended Dynamic API Builder UX

Current flow requires three separate screens. Proposed unified flow:

**"Data Models" tab within App Workspace:**
- List of entities for this app
- Each entity shows: name, api_path, field count, record count, status badges (public/private, CRUD operations enabled)
- Clicking an entity opens an inline panel:
  - Entity settings (name, path, access controls)
  - Field list with inline add/edit (no separate page)
  - **Endpoint preview box** showing:
    - `GET /api/{namespace}/entities/{api_path}` — List records
    - `POST /api/{namespace}/entities/{api_path}` — Create record
    - `GET /api/{namespace}/entities/{api_path}/{uuid}` — Get record
    - `PATCH /api/{namespace}/entities/{api_path}/{uuid}` — Update record
    - `DELETE /api/{namespace}/entities/{api_path}/{uuid}` — Delete record

**Field editor improvements:**
- Type selector should show friendly descriptions (not just enum values)
- `options` field for `enum` type should use a tag/chip input, not a raw JSON textarea
- Advanced options (validation_rules, metadata) should be collapsed by default

---

## 13. Recommended API Test Console

A lightweight test console inside the app workspace:

**Endpoint picker:** Dropdown of all available endpoints for the app (generated from entities + standard routes)

**Request builder:**
- Method (GET/POST/PATCH/DELETE) auto-set by endpoint
- Auth: toggle "Use Bearer token" → enter or generate token from existing membership
- Request body: JSON editor with schema validation against field definitions

**Response panel:**
- Status code (colour-coded)
- Response body (formatted JSON)
- Duration

**Curl export button:** One click copies the equivalent curl command.

This does not require new backend work — it is purely a Filament UI feature that calls the existing API routes.

---

## 14. Recommended Readiness Checklist

Every Studio App should display a readiness checklist in its workspace header. Checklist items:

| Check | Condition |
|---|---|
| App is active | `status = active AND is_enabled = true` |
| App has API key | At least one active, non-expired, non-revoked AppKey |
| At least one module enabled | `AppModule count > 0 AND is_enabled = true` |
| Dynamic API ready | If `dynamic_api` module enabled: at least one entity with at least one field |
| Auth module ready | If `auth` module enabled: at least one user with an active AppUserMembership |
| Media ready | If `media` module enabled: at least one MediaCollection |
| Devices ready | If `devices` module enabled: at least one DeviceType |

A "Readiness" badge on the app list (✓ Ready / ⚠ Setup Required) would allow operators to see the state at a glance.

---

## 15. Visitor Management SaaS Example Flow

This maps the visitor management SaaS scenario onto the current and proposed admin UI.

### Step 1: Create StudioApp `visitor-management`

**Current:** Works. Navigate to Studio Apps, create app with `api_namespace = visitor-management`.

**Friction:** User does not see the URL until they know to look for it. `status = Active` is default — app is live before configuration.

**Proposed:** Wizard step 1 creates the app in draft status, shows URL immediately.

---

### Step 2: Enable modules

**Current:** Navigate to App Modules, create 7 separate module records one by one.

**Friction:** 7 separate create actions. No explanation of what each module does. No bulk selection.

**Proposed:** Wizard step 2 shows a visual module picker with descriptions. Select all 7 in one step.

---

### Step 3: Add settings

**Current:** Navigate to Configuration → App Settings, create each setting individually.

Settings to create: `support_email`, `privacy_policy_url`, `default_retention_days`, `consent_required`, `host_notification_enabled`

**Friction:** Each setting requires selecting the app from a dropdown. `value` must be JSON-encoded. `type` must match the value format. No error if they don't match at the database level.

**Proposed:** Settings editor within the app workspace. Inline add. Type selector validates value format automatically.

---

### Step 4: Add feature flags

**Current:** Navigate to Configuration → Feature Flags, create 5 flag records.

Flags to create: `qr_pre_registration`, `host_notifications`, `visitor_badges`, `consent_capture`, `offline_checkin_queue`

**Friction:** Same as settings — repetitive, app dropdown required, no confirmation the flags will appear at the right endpoint.

**Proposed:** Feature flags editor within the app workspace. Toggle UI instead of a form for boolean flags.

---

### Step 5: Create dynamic entities

**Current:** Navigate to Dynamic API → Entities, create `visitors`, `hosts`, `visits`, `invitations`, `consents` one by one.

**Friction:** Each entity is a separate form with slug AND api_path (confusing duplication). After saving, no indication that the REST API is now accessible.

**Proposed:** Data models tab in app workspace. Add entity inline. Show generated endpoint URL immediately after creation.

---

### Step 6: Register devices

**Current:**
1. Navigate to Devices → Device Types, create `reception_kiosk`, `tablet_kiosk`, `security_desk`
2. Use API to register devices

**Friction:** Device type creation is a prerequisite but is not linked from device registration failure. The admin has no way to see "kiosk tried to register but no matching type exists."

**Proposed:** Device types and devices in the app workspace devices tab. Prerequisites warned inline.

---

### Step 7: Test endpoints

**Current:** Not possible in admin. Must use curl/Postman externally.

```bash
curl https://your-domain/api/visitor-management/status
curl https://your-domain/api/visitor-management/entities/visitors
```

**Proposed:** API test console in app workspace. Endpoint picker lists generated routes. Test in-browser.

---

### Step 8: Use logs to debug

**Current:** Navigate to Observability → API Request Logs, filter by app.

**This works reasonably well.** The log detail shows request/response payload, error messages, duration, and IP.

**Friction:** No per-app default filter. Failed requests mixed with successful ones. No "failed requests only" quick filter shortcut.

**Proposed:** API Logs tab in app workspace, pre-filtered to this app. Quick filter tabs: All / Errors / By Entity.

---

### Where the current app supports the Visitor Management SaaS well:

- ✓ All backend API routes exist and work
- ✓ Auth module supports user registration/login/logout/me
- ✓ Dynamic entities with full CRUD are functional
- ✓ Device registration and check-in endpoints exist
- ✓ Media upload and retrieval works
- ✓ Feature flags and settings are exposed via public API
- ✓ API request logging captures all requests with payload
- ✓ Policies restrict cross-app data access

### Where the UX is weak for this scenario:

- ✗ No guided setup — building this app requires 40+ manual admin actions
- ✗ No endpoint preview — developer must know URL patterns from memory or docs
- ✗ No test console — integration testing requires external tooling
- ✗ No template — no way to start from a "visitor management" template
- ✗ No readiness check — incomplete configuration is invisible
- ✗ Feature flag and settings creation is tedious at scale (5 settings + 5 flags = 10 separate form submissions)

---

## 16. Implementation Roadmap

### Phase 10B — Navigation & Terminology Cleanup *(Low effort, high impact)*

**Goal:** Make the current screens easier to understand without changing behavior.

- Rename navigation labels (see Section 9 table)
- Improve navigation group names
- Add helper text to empty states (every empty table should explain what the feature does)
- Add helper text to form fields (especially: api_namespace, module_key, DynamicEntity api_path vs slug)
- Add collapsible "advanced" sections in forms to hide metadata, sort_order, JSON fields
- No database changes, no new features

---

### Phase 10C — App Workspace Dashboard *(Medium effort, high impact)*

**Goal:** Make Studio App the primary workspace, not just a list page.

- Custom StudioApp view page replacing the default Filament view
- App health/readiness checklist component
- App stats widget (request count, error rate, last active)
- Recent logs panel filtered to this app
- Endpoint preview panel showing generated API base URL
- Module status badges (which modules are enabled)
- "What to do next" action cards for incomplete apps

---

### Phase 10D — Create API Wizard *(Medium-high effort, high impact)*

**Goal:** Let a new user create a working API in under 5 minutes.

- Multi-step wizard replacing bare "Create Studio App" form
- Step 1: App identity (name, description)
- Step 2: Feature selection (visual module picker with descriptions)
- Step 3: First API key (optional)
- Step 4: Review + activate (shows API URL)
- After wizard: redirect to App Workspace

---

### Phase 10E — Dynamic API Builder UX *(Medium effort, medium impact)*

**Goal:** Let developers define data models and see their API endpoints in one place.

- Data Models tab in App Workspace combining entities + fields
- Inline field editor (no separate page for fields)
- Endpoint preview per entity
- Friendly options editor for enum fields (tag input instead of JSON textarea)
- Advanced options (validation_rules, metadata) collapsed by default

---

### Phase 10F — API Test Console *(Medium effort, high impact)*

**Goal:** Let developers test their APIs without leaving the admin.

- Endpoint picker in App Workspace (lists all routes for this app's entities + standard routes)
- Auth panel (select or generate a test Bearer token)
- Request body editor with field type hints
- Response panel (status, body, duration)
- Curl export button

---

### Phase 10G — Documentation Site *(Low priority)*

**Goal:** Public API documentation for app consumers.

- Docusaurus or similar — deferred until UX flow is stable
- Only after Phases 10B–10F are complete

---

## 17. Priority Matrix

| Phase | Effort | User Impact | Business Impact | Priority |
|---|---|---|---|---|
| 10B — Labels & helper text | Low | High | Medium | **Immediate** |
| 10C — App Workspace | Medium | Very High | High | **Next** |
| 10D — Create Wizard | Medium-High | Very High | High | **Next** |
| 10E — Dynamic API Builder UX | Medium | High | Medium | **After 10C** |
| 10F — API Test Console | Medium | High | High | **After 10E** |
| 10G — Docs Site | Medium | Low (for now) | Low | **Deferred** |

---

## 18. What NOT to Build Yet

The following are important but premature:

- **Docusaurus / documentation site** — UX must stabilize first
- **Billing / Stripe integration** — foundation exists (Phase 9), billing logic deferred to Phase 11+
- **Real custom-domain routing** — foundation exists (ClientDomain), automation deferred
- **Real SMTP sending** — foundation exists (ClientSmtpConfig), actual sending deferred
- **Tenancy packages** — no separate databases or full tenant isolation
- **No-code workflow engine** — out of scope
- **Plugin marketplace** — out of scope
- **Mobile-specific admin** — Filament is already responsive
- **GraphQL API** — not needed; REST is sufficient for current use cases
- **Real-time features** — websockets, webhooks deferred

---

## Appendix A: Current API Endpoint Map

All routes scoped to `/api/{namespace}/`:

| Method | Path | Auth | Module Required |
|---|---|---|---|
| GET | `/{app}/status` | No | None |
| POST | `/{app}/auth/register` | No | auth |
| POST | `/{app}/auth/login` | No | auth |
| POST | `/{app}/auth/logout` | Yes | auth |
| GET | `/{app}/auth/me` | Yes | auth |
| GET | `/{app}/settings` | No | settings |
| GET | `/{app}/feature-flags` | No | feature_flags |
| GET | `/{app}/media-collections` | Yes | media |
| GET | `/{app}/media-collections/{id}` | Yes | media |
| POST | `/{app}/media` | Yes | media |
| GET | `/{app}/media` | Yes | media |
| GET | `/{app}/media/{id}` | Conditional | media |
| GET | `/{app}/media/{id}/download` | Conditional | media |
| PATCH | `/{app}/media/{id}` | Yes | media |
| DELETE | `/{app}/media/{id}` | Yes | media |
| POST | `/{app}/devices/register` | Yes | devices |
| POST | `/{app}/devices/check-in` | Yes | devices |
| GET | `/{app}/devices/me` | Yes | devices |
| PATCH | `/{app}/devices/me` | Yes | devices |
| GET | `/{app}/entities` | Conditional | dynamic_api |
| GET | `/{app}/entities/{entity}/schema` | Conditional | dynamic_api |
| GET | `/{app}/entities/{entity}` | Conditional | dynamic_api |
| GET | `/{app}/entities/{entity}/{uuid}` | Conditional | dynamic_api |
| POST | `/{app}/entities/{entity}` | Yes | dynamic_api |
| PATCH | `/{app}/entities/{entity}/{uuid}` | Yes | dynamic_api |
| DELETE | `/{app}/entities/{entity}/{uuid}` | Yes | dynamic_api |

---

## Appendix B: Model Inventory

| Model | Description | Relations |
|---|---|---|
| StudioApp | Root API app | → AppModule, AppKey, AppUserMembership, AppSetting, FeatureFlag, MediaCollection, MediaItem, DeviceType, Device, DeviceCheckIn, DynamicEntity, DynamicRecord, User (via pivot), ClientAccount |
| AppModule | Feature enablement flag | → StudioApp |
| AppKey | Server API key | → StudioApp |
| AppUserMembership | User ↔ App link with role | → StudioApp, User |
| AppSetting | Key-value runtime config | → StudioApp |
| FeatureFlag | Boolean feature toggle | → StudioApp |
| ApiRequestLog | Request log entry | → StudioApp, User |
| MediaCollection | Media bucket | → StudioApp, MediaItem |
| MediaItem | Uploaded file record | → StudioApp, MediaCollection |
| DeviceType | Device category | → StudioApp |
| Device | Registered device | → StudioApp, DeviceType, User |
| DeviceCheckIn | Device health report | → StudioApp, Device |
| DynamicEntity | Data model definition | → StudioApp, DynamicField, DynamicRecord |
| DynamicField | Field definition | → DynamicEntity |
| DynamicRecord | Data row | → StudioApp, DynamicEntity |
| User | Platform user | → AppUserMembership, ClientUserMembership |
| ClientAccount | Org/tenant owner | → StudioApp, ClientUserMembership, ClientSubscription, ClientDomain, ClientSmtpConfig |
| ClientUserMembership | User ↔ Org link | → User, ClientAccount |
| SubscriptionPlan | Plan catalog entry | — |
| ClientSubscription | Per-org subscription | → ClientAccount, SubscriptionPlan |
| ClientDomain | Custom domain record | → ClientAccount |
| ClientSmtpConfig | SMTP config record | → ClientAccount |

---

## Summary

**Current state:** API Studio is a technically complete backend API platform with a generic admin UI. All features work correctly but are presented as raw database resources with no product guidance.

**Main gaps:**
1. No guided "create API" flow
2. No endpoint preview
3. No readiness checklist
4. No test console
5. Confusing terminology and navigation
6. No app-centric workspace
7. Generic dashboard

**Next step:** Phase 10B — rename labels and add helper text (immediate, no risk, high readability impact). Then Phase 10C to build the App Workspace Dashboard.

**No backend behavior was changed. No new features were implemented. No tests were written. No Pint run needed (no PHP files modified).**
