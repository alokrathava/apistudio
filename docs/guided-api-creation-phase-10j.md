# Phase 10J — Guided API Creation & Dynamic API Builder

## What Was Built

Phase 10J introduces a beginner-friendly wizard for creating a full API App from scratch, plus a streamlined Data Model Builder for adding models to existing apps.

---

## Create API Wizard

**Route:** `/admin/create-api`  
**Navigation:** API Apps → Create API App  
**Class:** `App\Filament\Pages\CreateApiWizard`  
**View:** `resources/views/filament/pages/create-api-wizard.blade.php`

A 9-step Filament wizard that guides a user from idea to a working API App in one flow.

### Step 1 — API App Identity

- **Template selection:** Blank API App or Visitor Management SaaS
  - Selecting Visitor Management auto-fills features, settings, and feature flags in later steps
- **Name** (required) — auto-generates slug and api_namespace
- **Slug** (required, unique) — used in the database
- **API Namespace** (required, unique) — becomes `/api/{namespace}` base URL
- **Organisation/Client** (optional) — linked to a ClientAccount
- **Description**
- Live base URL preview: `/api/{namespace}`

### Step 2 — Choose Features

Seven feature options with beginner-friendly descriptions and example endpoints:

| Key | Label | Example Endpoint |
|-----|-------|-----------------|
| `auth` | Auth | `POST /api/{app}/auth/login` |
| `settings` | Settings | `GET /api/{app}/settings` |
| `feature_flags` | Feature Flags | `GET /api/{app}/feature-flags` |
| `media` | Media | `POST /api/{app}/media` |
| `devices` | Devices | `POST /api/{app}/devices` |
| `dynamic_api` | Dynamic API | `GET /api/{app}/entities/{model}` |
| `observability` | Observability | Internal logging |

Default selection: auth, settings, feature_flags, dynamic_api, observability.

### Step 3 — First API Key (optional)

- Toggle to create a key now or skip
- Key name, abilities (TagsInput), expiry (optional)
- Uses `AppKey::generateKey()` — raw key shown once in a notification, never stored
- Skip: workspace readiness checklist will flag the missing key

### Step 4 — First App Access (optional)

- Toggle to add a user now or skip
- User select, role (Owner/Admin/Developer/Viewer)
- Creates `AppUserMembership` with Active status
- Helper text explains the difference from Filament admin roles

### Step 5 — Starter Config

Conditional on selected features:

**Settings** (if `settings` feature selected):
- Suggested keys: support_email, privacy_policy_url, terms_url, default_retention_days, maintenance_message, consent_required, host_notification_enabled
- Created with `value = ['value' => null]` and `is_public = true`

**Feature Flags** (if `feature_flags` feature selected):
- Suggested keys: beta_enabled, new_dashboard, media_uploads_enabled, qr_pre_registration, host_notifications, visitor_badges, consent_capture, offline_checkin_queue, visitor_exports
- Created as disabled (`is_enabled = false`)

### Step 6 — First Data Model (conditional on `dynamic_api` feature)

- Toggle to create a model now or skip
- Model name (auto-generates api_path)
- API path (e.g. `visitors` → `/api/{app}/entities/visitors`)
- Access flags: public/private read, allow create/read/update/delete
- Default: private, all CRUD enabled

### Step 7 — Add Fields Inline

Repeater with per-field:
- Key (snake_case), Label, Type
- Beginner-friendly types: Text, Long Text, Number, Decimal, Yes/No, Date, Date & Time, Email, URL, Dropdown, JSON, List, Media File ID
- Dropdown (enum) fields: TagsInput for options (no raw JSON)
- Flags: required, unique, searchable, filterable

### Step 8 — Endpoint Preview

Computed HTML showing all endpoints based on chosen features and data model. Color-coded by HTTP method. Refreshes reactively as the user fills earlier steps.

### Step 9 — Review & Create

Summary table showing all choices. Warning banner if an API key will be created (key shown once). Submit button triggers `create()`.

### On Submit

Everything created in a single `DB::transaction`:

1. `StudioApp` — Active, enabled
2. `AppModule` records — one per selected feature
3. `AppKey` — if requested (raw key stored in notification only)
4. `AppUserMembership` — if requested
5. `AppSetting` records — one per selected setting key
6. `FeatureFlag` records — one per selected flag key
7. `DynamicEntity` — if configured
8. `DynamicField` records — one per field in the repeater

On success:
- If API key created: persistent warning notification with raw key
- Success notification
- Redirect to App Workspace with `?created=1`

---

## Data Model Builder

**Route:** `/admin/studio-apps/{record}/data-model-builder`  
**Navigation:** Accessible via "Create Data Model" header action in the App Workspace  
**Class:** `App\Filament\Resources\StudioApps\Pages\DataModelBuilder`  
**View:** `resources/views/filament/resources/studio-apps/pages/data-model-builder.blade.php`

A simpler, focused page for adding a new Data Model to an existing API App.

### Form Fields

- Model name (auto-generates api_path)
- API path with live endpoint preview
- Public/private toggle
- Allow create/read/update/delete checkboxes
- Fields repeater (same schema as wizard step 7)

### On Save

- Creates `DynamicEntity` and `DynamicField` records in a transaction
- Redirects back to the App Workspace

---

## Visitor Management Template

When "Visitor Management SaaS" is selected in Step 1:

**Features auto-selected:** auth, settings, feature_flags, media, devices, dynamic_api, observability

**Suggested settings:** support_email, privacy_policy_url, default_retention_days, consent_required, host_notification_enabled

**Suggested feature flags:** qr_pre_registration, host_notifications, visitor_badges, consent_capture, offline_checkin_queue, visitor_exports

**Suggested first data model:** Visitors with fields like full_name, email, visitor_type (enum: guest/vendor/interview/courier), consent_accepted.

The template only pre-fills suggestions — the user still reviews and confirms each step.

---

## Practice-Ready Workspace Flow

After wizard completion, the workspace shows a dismissable green banner:

> 🎉 Your API App is ready! Practice using it:
> 1. Scroll to API Docs and find an endpoint
> 2. Copy a cURL example and paste it in your terminal
> 3. Or use the Test Console to send a request directly
> 4. Check the API Logs to see your request logged
> 5. Come back and add more Data Models or Features anytime

The workspace also shows:
- Base API URL
- Generated API Docs
- Test Console
- Readiness Checklist
- Health Dashboard (if Observability enabled)

---

## Safety Rules Implemented

- Raw API key never stored — only prefix (first 12 chars) and SHA-256 hash
- Duplicate `slug` and `api_namespace` rejected by unique validation
- No public entities created unless user explicitly selects public read
- All creation wrapped in `DB::transaction` — rollback on any failure
- No duplicate module keys created per app
- Enum options stored as array (not raw JSON)
- Default field type is `string` (safe default)
- Starter settings default to `is_public = true`, `value = ['value' => null]`
- Starter flags default to `is_enabled = false`

---

## Beginner Language

UI uses:
- API App (not StudioApp)
- Feature (not Module)
- API Key (not AppKey)
- App Access (not AppUserMembership)
- Data Model (not DynamicEntity)
- Field (not DynamicField)
- Generated Endpoints (not routes)

Technical terms only appear in helper text, not primary labels.

---

## What Was Intentionally Not Built

- Docusaurus or any external frontend
- Advanced template marketplace
- Multi-step template editing wizard
- QR code generation for visitor badges
- Host notification delivery
- OpenAPI/Postman export
- All 5 Visitor Management data models at once (only first model guided)
- Advanced role permission builder
- Multi-tenant billing or domain configuration

---

## Files Created / Changed

**New files:**
- `app/Filament/Pages/CreateApiWizard.php`
- `resources/views/filament/pages/create-api-wizard.blade.php`
- `app/Filament/Resources/StudioApps/Pages/DataModelBuilder.php`
- `resources/views/filament/resources/studio-apps/pages/data-model-builder.blade.php`
- `tests/Feature/Phase10JGuidedApiCreationTest.php`
- `docs/guided-api-creation-phase-10j.md`

**Modified files:**
- `app/Filament/Resources/StudioApps/StudioAppResource.php` — added `data-model-builder` page registration
- `app/Filament/Resources/StudioApps/Pages/AppWorkspace.php` — added "Create Data Model" header action, `isJustCreated()` method
- `resources/views/filament/resources/studio-apps/pages/app-workspace.blade.php` — added post-create practice guidance banner

---

## Test Results

22 new tests added in `Phase10JGuidedApiCreationTest`, all passing.  
Full suite: 694/694 tests pass. Pint clean.

---

## Next Phase Recommendation

**Phase 10K — API Documentation & Developer Experience**

- Public-facing API documentation page (read-only, shareable URL)
- Versioned API endpoint documentation
- Per-endpoint schema documentation from DynamicField definitions
- Postman/OpenAPI collection export
- API changelog notes per app
- "Try it" embedded test console on docs page

Or alternatively:

**Phase 10K — Multi-tenant Onboarding & Client Portal**

- Client-facing dashboard for their API Apps
- Self-service API key management for clients
- Usage stats visible to client account owners
