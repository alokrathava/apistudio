# Phase 10B — UX Polish: Navigation, Labels, Helper Text & Empty States

## Summary

Phase 10B applies UX polish to all Filament admin resources. No backend API behavior was changed, no database changes were made, and no existing resources were removed.

---

## 1. Navigation Label Changes

| Resource Class | Old Label | New Label | Old Group | New Group |
|---|---|---|---|---|
| StudioAppResource | Studio Apps | API Apps | Platform | API Apps |
| AppModuleResource | App Modules | Features | Platform | API Apps |
| AppKeyResource | App Keys | API Keys | Platform | API Apps |
| AppUserMembershipResource | App Memberships | App Access | Access | Access |
| AppSettingResource | App Settings | Settings | Configuration | Configuration |
| ApiRequestLogResource | API Request Logs | API Logs | Observability | Observability |
| MediaCollectionResource | Collections | Media Collections | Media | Media |
| MediaItemResource | Media Items | Uploaded Files | Media | Media |
| DynamicEntityResource | Entities | Data Models | Dynamic API | Dynamic API |
| DynamicFieldResource | Fields | Fields | Dynamic API | Dynamic API |
| DynamicRecordResource | Records | Data Records | Dynamic API | Dynamic API |
| ClientAccountResource | Client Accounts | Organizations | SaaS / Clients | SaaS / Clients |
| ClientUserMembershipResource | Client Members | Org Members | SaaS / Clients | SaaS / Clients |
| ClientSmtpConfigResource | SMTP Configs | Email Config | SaaS / Clients | SaaS / Clients |
| ClientDomainResource | Client Domains | Domains | SaaS / Clients | SaaS / Clients |
| ClientSubscriptionResource | Client Subscriptions | Subscriptions | SaaS / Clients | SaaS / Clients |

### Model Labels Added

All resources received `$modelLabel` and `$pluralModelLabel` so Filament generates correct button text like "Create API App" instead of "Create Studio App".

---

## 2. Form Helper Text Improvements

### StudioAppResource / API Apps
- `name`: Explains human-readable app name with example (Visitor Management)
- `status`: Explains active/inactive/maintenance/archived behavior
- `slug`: Notes auto-generation from name
- `api_namespace`: Shows route pattern `/api/visitor-management/...`
- `is_enabled`: Notes disables even if status is active
- `client_account_id` (now labelled Organization): Notes optional ownership

### AppModuleResource / Features
- `module_key` (now labelled Feature): Each option now shows what it enables, e.g. "Auth — register/login/logout/me endpoints"
- `name`: Notes human-readable
- `is_enabled`: Notes disabling without removing

### AppKeyResource / API Keys
- `name`: Suggests descriptive names like "Production Server", "CI/CD Pipeline"
- `expires_at`: Notes auto-revoke behavior

### AppUserMembershipResource / App Access
- `studio_app_id`: Notes which API App the user gets access to
- `role`: Notes differs from Filament admin roles
- `status`: Notes only active members access protected APIs
- `permissions`: Notes fine-grained access control

### AppSettingResource / Settings
- `key`: Example key names for reference
- `label`: Notes human-readable admin label
- `type`: Notes cast/validation behavior
- `value`: JSON examples for all types: string, boolean, integer, array, object
- `is_public`: Notes exposure via `/api/{app}/settings`
- `is_encrypted`: Notes never returned via API or admin
- `group` + `sort_order` moved to collapsed Advanced section

### FeatureFlagResource / Feature Flags
- `key`: Examples referencing Visitor Management use case (qr_pre_registration, host_notifications, visitor_badges)
- `is_enabled`: Notes it's the main on/off switch
- `is_public`: Notes `/api/{app}/feature-flags` exposure
- `rollout_percentage`, `starts_at`, `ends_at`, `conditions` moved to collapsed "Rollout & Scheduling" section

### MediaCollectionResource / Media Collections
- `name`: Visitor Management examples (Avatars, Consent PDFs, Badge Photos)
- `slug`: Notes auto-generation
- `visibility`: Explains public/private/internal behavior
- `metadata` moved to collapsed Advanced section

### MediaItemResource / Uploaded Files
- `media_collection_id`: Examples (Consent PDFs, Avatars)
- `visibility`: Explains public/private/internal/archived behavior

### DeviceTypeResource / Device Types
- `key`: Visitor Management examples (reception-kiosk, tablet-kiosk, security-desk)
- `name`: Notes human-readable
- `category`: Notes grouping purpose
- `is_enabled`: Notes rejected during registration if disabled
- `capabilities`: JSON array example

### DynamicEntityResource / Data Models
- `name`: Visitor Management examples (Visitors, Hosts, Visits, Invitations)
- `slug`: Internal identifier example
- `api_path`: Shows generated endpoint pattern `/api/{app}/entities/visitors`
- `is_enabled`: Notes API requests ignored when disabled
- `is_public`: Notes unauthenticated read behavior
- `metadata` moved to collapsed Advanced section

### DynamicFieldResource / Fields
- `key`: Notes snake_case JSON property name, examples (full_name, badge_number)
- `label`: Notes human-readable
- `type`: Notes validation behavior
- `is_required`: Notes required in create/update payloads
- `is_unique`: Notes uniqueness scope within Data Model
- `options`: Visitor-specific enum example: `["guest","vendor","interview","employee"]`
- `default_value`, `validation_rules`, `metadata` moved to collapsed Advanced section

### DynamicRecordResource / Data Records
- `dynamic_entity_id`: Notes which Data Model (Visitors, Hosts)
- `data`: JSON example with Visitor Management context

### ClientAccountResource / Organizations
- `name`: Example: Acme Corp
- `slug`: Notes auto-generation

### ClientSmtpConfigResource / Email Config
- `status`: Notes SMTP records are structural only; real sending not implemented

### ClientDomainResource / Domains
- `domain`: Notes real domain routing not yet active

### SubscriptionPlanResource
- `price_cents`: Notes plan records are structural; real billing not implemented

---

## 3. Empty States

| Table | Heading | Description |
|---|---|---|
| StudioAppsTable | Create your first API App | API App is the root container... |
| AppModulesTable | No features enabled yet | Enable Auth, Media, Devices... |
| DynamicEntitiesTable | Create your first Data Model | Data Models define generated CRUD APIs... |
| DynamicFieldsTable | No fields defined yet | Fields define schema, validation... |
| ApiRequestLogsTable | No API requests logged yet | Requests appear after endpoints are called... |
| MediaItemsTable | No uploaded files yet | Files uploaded through Media API... |
| DevicesTable | No devices registered yet | Register through /api/{app}/devices/register... |
| DeviceCheckInsTable | No device check-ins yet | Read-only health reports from registered devices |

---

## 4. Advanced Field Sections (Collapsed)

| Form | Fields Moved to Advanced |
|---|---|
| AppSettingForm | `group`, `sort_order` |
| FeatureFlagForm | `rollout_percentage`, `starts_at`, `ends_at`, `conditions` (section: "Rollout & Scheduling") |
| MediaCollectionForm | `metadata` |
| DynamicEntityForm | `metadata` (renamed section from "Metadata" to "Advanced") |
| DynamicFieldForm | `options`, `default_value`, `validation_rules`, `metadata` |

---

## 5. Visitor Management SaaS Examples Added

Helper text throughout references the Visitor Management SaaS context:
- API namespace: `visitor-management`
- Data Models: visitors, hosts, visits, invitations
- Media collections: Consent PDFs, Badge Photos, Avatars
- Device types: reception-kiosk, tablet-kiosk, security-desk
- Feature flags: qr_pre_registration, host_notifications, visitor_badges
- Field types: full_name, badge_number, role (enum: guest/vendor/interview/employee)

---

## 6. Column and Filter Labels Updated

"Studio App" labels in table columns and filters updated to "API App" across:
- AppModulesTable (column + filter)
- AppKeysTable (column + filter)
- AppSettingsTable (column + filter)
- DevicesTable (filter)
- DeviceTypesTable (column + filter)
- FeatureFlagsTable (column + filter)
- MediaCollectionsTable (column + filter)
- MediaItemsTable (filter)
- AppKeyResource infolist

`Module Key` column in AppModulesTable renamed to `Feature`.

---

## 7. What Was Intentionally NOT Changed

- No model class names changed
- No database table names changed
- No API routes changed
- No API behavior changed
- No backend logic changed
- No new Filament pages or wizards added
- No Docusaurus or external docs created
- No new packages installed
- No Vite or frontend changes
- key_hash field remains hidden in AppKey
- API Logs remain list/view only
- Device Check-ins remain list/view only

---

## 8. Test Results

- New Phase 10B tests: 24 tests, 28 assertions — all passing
- Full test suite: 439 tests — all passing (408 existing + 24 new + 7 existing unit)
- Pint: clean

---

## 9. Next Recommended Phase

**Phase 10C — App Workspace Dashboard**

Build a per-app workspace dashboard showing:
- App status, modules enabled, key counts
- Quick navigation to resources scoped to that app
- Recent API logs, recent device check-ins
- Data model count and recent records
- Quick "Create Data Model" / "Enable Feature" actions
- Scoped to a single API App context

This would give the "where do I start?" orientation that new users need after creating their first API App.
