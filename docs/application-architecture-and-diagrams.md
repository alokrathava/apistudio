# API Studio — Application Architecture & System Diagrams

> **Audience:** Developers, future team members, and product stakeholders.  
> **Last updated:** 2026-05-31  
> **Phase coverage:** Phases 0–10K  

---

## Table of Contents

1. [Executive Summary](#1-executive-summary)
2. [Product Architecture Overview](#2-product-architecture-overview)
3. [System Context Diagram](#3-system-context-diagram)
4. [High-Level Laravel Architecture](#4-high-level-laravel-architecture)
5. [App-Scoped API Architecture](#5-app-scoped-api-architecture)
6. [API Request Runtime Flow](#6-api-request-runtime-flow)
7. [Filament Admin Architecture](#7-filament-admin-architecture)
8. [App Workspace Architecture](#8-app-workspace-architecture)
9. [Guided API Creation Architecture](#9-guided-api-creation-architecture)
10. [Dynamic API / Headless CMS Architecture](#10-dynamic-api--headless-cms-architecture)
11. [Generated API Documentation Architecture](#11-generated-api-documentation-architecture)
12. [Live API Test Console Architecture](#12-live-api-test-console-architecture)
13. [Observability Architecture](#13-observability-architecture)
14. [API Health Dashboard Architecture](#14-api-health-dashboard-architecture)
15. [Health Alerts Architecture](#15-health-alerts-architecture)
16. [Alert Notification Architecture](#16-alert-notification-architecture)
17. [SaaS / Client Foundation Architecture](#17-saas--client-foundation-architecture)
18. [Security Architecture](#18-security-architecture)
19. [Database Relationship Diagrams](#19-database-relationship-diagrams)
20. [Visitor Management SaaS Example](#20-visitor-management-saas-example)
21. [Deployment / Runtime Architecture](#21-deployment--runtime-architecture)
22. [Current Limitations and Future Architecture](#22-current-limitations-and-future-architecture)
23. [Architecture Decision Records](#23-architecture-decision-records)
24. [Key Files and Responsibilities](#24-key-files-and-responsibilities)

---

## 1. Executive Summary

**API Studio** is a backend API management platform built with Laravel and Filament. It lets you build, manage, and monitor production-ready APIs without writing a custom backend from scratch.

### What it does in plain language

Think of API Studio as a **control center for APIs**. Instead of building a new Laravel app for every project, you create an "API App" (called a Studio App) inside API Studio. Each Studio App gets its own:

- **URL prefix** — all API calls go to `/api/{your-app}/...`
- **API Keys** — to authenticate external clients (mobile apps, PWAs, kiosks)
- **Feature modules** — auth, media uploads, devices, dynamic data models
- **Monitoring** — every API call is logged, health is tracked, and alerts fire if something goes wrong

### Who is it for?

| Role | How they use it |
|---|---|
| **Platform Admin** | Manages the Filament admin panel, creates apps, manages users |
| **Developer** | Builds client apps (PWA, mobile, kiosk) that call the API Studio API |
| **API Consumer** | Any app, device, or service that sends HTTP requests to the API |
| **Client Organization** | A business that owns one or more Studio Apps |

### Core building blocks

| Concept | What it means |
|---|---|
| **Studio App** | The root container for one API project (e.g. `visitor-management`) |
| **App Module** | A feature toggle (e.g. enable/disable the media module) |
| **App Key** | A Sanctum-powered API key for authenticating external clients |
| **Dynamic Entity** | A custom data model you define without writing migrations (like a CMS content type) |
| **Dynamic Field** | A typed column definition within a Dynamic Entity |
| **Dynamic Record** | A row of data for a Dynamic Entity, stored as JSON |
| **App Workspace** | The admin dashboard page for a specific Studio App |
| **API Request Log** | A record of every HTTP call made to the app's API |
| **Health Alert** | An automated alert when error rates, latency, or failure thresholds are breached |

---

## 2. Product Architecture Overview

API Studio is organized into distinct product layers. Each layer has a focused responsibility.

```mermaid
graph TB
    subgraph Admin["Filament Admin UI (Internal)"]
        AW[App Workspace]
        WIZ[API Creation Wizard]
        RES[Filament Resources]
    end

    subgraph Runtime["API Runtime (External-facing)"]
        MID[Middleware Pipeline]
        CTRL[API Controllers]
        DYN[Dynamic API Engine]
    end

    subgraph Core["Core Platform"]
        APP[Studio Apps]
        MOD[App Modules]
        KEY[App Keys]
        SET[App Settings]
        FLAG[Feature Flags]
    end

    subgraph Data["Data Layer"]
        DB[MySQL Database]
        STORE[File Storage]
        DYNREC[Dynamic Records JSON]
    end

    subgraph Observability["Observability"]
        LOG[API Request Logger]
        HEALTH[Health Dashboard]
        ALERT[Health Alerts]
        NOTIF[Notifications & Digests]
    end

    subgraph SaaS["SaaS / Client Foundation"]
        CLIENT[Client Accounts]
        PLAN[Subscription Plans]
        RBAC[Roles & Policies]
    end

    Admin --> Core
    Admin --> Observability
    Runtime --> Core
    Runtime --> Data
    Runtime --> Observability
    Core --> Data
    SaaS --> Core
```

**What each layer does:**

- **Filament Admin UI** — the internal web panel where admins manage everything. No external users touch this.
- **API Runtime** — the HTTP API that external clients (mobile apps, kiosks, PWAs) call.
- **Core Platform** — the foundational entities: apps, modules, keys, settings, feature flags.
- **Data Layer** — MySQL for structured data, file storage for media, JSON columns for dynamic records.
- **Observability** — logging every request, computing health metrics, firing alerts, sending notifications.
- **SaaS / Client Foundation** — the scaffolding for multi-tenant ownership (structure in place, billing execution deferred).

---

## 3. System Context Diagram

This diagram shows who interacts with API Studio and how.

```mermaid
graph TB
    ADMIN["Platform Admin\n(Filament UI)"]
    DEV["Developer\n(builds client apps)"]
    PWA["Client App / PWA\n(HTTP API consumer)"]
    MOB["Mobile App\n(HTTP API consumer)"]
    KIOSK["Device / Kiosk\n(Device API)"]
    CLIENT["Client Organization\n(owns Studio Apps)"]
    EMAIL["Email Recipient\n(alert notifications)"]
    WEBHOOK["Webhook Receiver\n(external system)"]

    subgraph STUDIO["API Studio"]
        FADMIN["Filament Admin Panel"]
        APIRUNTIME["API Runtime\n/api/{app}/..."]
        SCHEDULER["Laravel Scheduler\n(health eval, digest, prune)"]
        MAIL["Mail Transport\n(SMTP)"]
        WEBHOOKDEL["Webhook Delivery\n(HTTP POST)"]
    end

    DB[("MySQL\nDatabase")]
    STORAGE[("File\nStorage")]

    ADMIN -->|manages apps, users, settings| FADMIN
    CLIENT -->|owns Studio Apps via Client Account| FADMIN
    DEV -->|reads docs, tests endpoints| FADMIN
    PWA -->|API calls| APIRUNTIME
    MOB -->|API calls| APIRUNTIME
    KIOSK -->|device check-in, data| APIRUNTIME
    APIRUNTIME --> DB
    APIRUNTIME --> STORAGE
    FADMIN --> DB
    SCHEDULER -->|evaluates health, sends digests| MAIL
    SCHEDULER -->|evaluates health, sends webhooks| WEBHOOKDEL
    MAIL --> EMAIL
    WEBHOOKDEL --> WEBHOOK
```

**Key points:**
- External client apps never touch the Filament admin panel — they only call `/api/{app}/...`
- The scheduler runs silently in the background: pruning logs, evaluating health, sending digest emails
- Webhook delivery pushes alerts to external systems (e.g. Slack, custom receivers)

---

## 4. High-Level Laravel Architecture

This shows how a request moves through the Laravel application layers.

```mermaid
graph LR
    subgraph HTTP["HTTP Layer"]
        ROUTES["routes/api.php\nroutes/web.php"]
        MW["Middleware Stack"]
    end

    subgraph App["Application Layer"]
        CTRL["Controllers\napp/Http/Controllers/Api/"]
        SVC["Services\napp/Services/"]
        POLICY["Policies\napp/Policies/"]
    end

    subgraph Domain["Domain Layer"]
        MODEL["Eloquent Models\napp/Models/"]
        ENUM["Enums\napp/Enums/"]
    end

    subgraph Infra["Infrastructure"]
        DB["MySQL\n(database)"]
        STORAGE["Filesystem\n(storage)"]
        MAIL["Mailer\n(SMTP)"]
        CACHE["Cache\n(Redis/file)"]
    end

    subgraph Admin["Admin Layer"]
        FILAMENT["Filament Resources\napp/Filament/Resources/"]
        PAGES["Filament Pages\napp/Filament/Pages/"]
    end

    subgraph Schedule["Background"]
        CMDS["Artisan Commands\napp/Console/Commands/"]
        SCHED["routes/console.php\n(scheduler)"]
    end

    ROUTES --> MW --> CTRL
    CTRL --> SVC
    CTRL --> POLICY
    SVC --> MODEL
    MODEL --> DB
    MODEL --> STORAGE
    SVC --> MAIL
    FILAMENT --> MODEL
    PAGES --> MODEL
    SCHED --> CMDS
    CMDS --> SVC
    CMDS --> MODEL
```

**Laravel layers explained:**

| Layer | What it does |
|---|---|
| **Routes** | Define which URL maps to which controller/middleware |
| **Middleware** | Runs before/after every request (auth, logging, app resolution) |
| **Controllers** | Handle a single endpoint's input/output |
| **Services** | Contain complex business logic (health evaluation, webhook delivery, doc generation) |
| **Policies** | Answer "can this user do this action?" for authorization |
| **Models** | Represent database tables, define relationships |
| **Enums** | Type-safe constants (status values, role names, field types) |
| **Commands** | Background tasks run by the scheduler |

---

## 5. App-Scoped API Architecture

Every Studio App is an isolated API project. This diagram shows everything a Studio App owns.

**What "app-scoped" means:** All data belongs to one Studio App. App A cannot see App B's records, keys, users, or logs. The isolation is enforced at the database level (every table has a `studio_app_id` foreign key) and at the middleware level (the `ResolveStudioApp` middleware gates every request).

```mermaid
erDiagram
    StudioApp {
        int id
        string name
        string namespace
        string status
        int client_account_id
    }

    AppModule {
        int id
        int studio_app_id
        string name
        bool is_enabled
    }

    AppKey {
        int id
        int studio_app_id
        string name
        string key_hash
        string abilities
        datetime last_used_at
    }

    AppUserMembership {
        int id
        int studio_app_id
        int user_id
        string role
        string status
    }

    AppSetting {
        int id
        int studio_app_id
        string key
        string value
        bool is_public
        bool is_encrypted
    }

    FeatureFlag {
        int id
        int studio_app_id
        string name
        bool is_enabled
    }

    ApiRequestLog {
        int id
        int studio_app_id
        string method
        string path
        int status_code
        int duration_ms
        json request_payload
        json response_payload
    }

    AppHealthAlert {
        int id
        int studio_app_id
        string alert_type
        string level
        string status
        json context
    }

    AppHealthAlertNotification {
        int id
        int studio_app_id
        int app_health_alert_id
        string channel
        string status
        json payload
    }

    DynamicEntity {
        int id
        int studio_app_id
        string name
        string api_path
        string status
    }

    DynamicField {
        int id
        int dynamic_entity_id
        string name
        string type
        bool is_required
        json validation_rules
    }

    DynamicRecord {
        int id
        int dynamic_entity_id
        int studio_app_id
        json data
        string status
    }

    MediaCollection {
        int id
        int studio_app_id
        string name
        string visibility
    }

    MediaItem {
        int id
        int media_collection_id
        int studio_app_id
        string filename
        string path
    }

    DeviceType {
        int id
        int studio_app_id
        string name
        string category
    }

    Device {
        int id
        int studio_app_id
        int device_type_id
        string identifier
        string status
    }

    DeviceCheckIn {
        int id
        int device_id
        int studio_app_id
        json metadata
    }

    StudioApp ||--o{ AppModule : "has"
    StudioApp ||--o{ AppKey : "has"
    StudioApp ||--o{ AppUserMembership : "has"
    StudioApp ||--o{ AppSetting : "has"
    StudioApp ||--o{ FeatureFlag : "has"
    StudioApp ||--o{ ApiRequestLog : "logs"
    StudioApp ||--o{ AppHealthAlert : "tracks"
    StudioApp ||--o{ AppHealthAlertNotification : "sends"
    StudioApp ||--o{ DynamicEntity : "defines"
    StudioApp ||--o{ DynamicRecord : "stores"
    StudioApp ||--o{ MediaCollection : "owns"
    StudioApp ||--o{ MediaItem : "owns"
    StudioApp ||--o{ DeviceType : "has"
    StudioApp ||--o{ Device : "manages"
    StudioApp ||--o{ DeviceCheckIn : "records"
    DynamicEntity ||--o{ DynamicField : "has"
    DynamicEntity ||--o{ DynamicRecord : "stores"
    MediaCollection ||--o{ MediaItem : "contains"
    DeviceType ||--o{ Device : "classifies"
    Device ||--o{ DeviceCheckIn : "logs"
    AppHealthAlert ||--o{ AppHealthAlertNotification : "triggers"
```

---

## 6. API Request Runtime Flow

This sequence diagram shows exactly what happens when an external client makes an API request.

**Example:** A visitor management PWA calls `POST /api/visitor-management/entities/visitors` to log a new visitor check-in.

```mermaid
sequenceDiagram
    participant Client as Client App / PWA
    participant Router as Laravel Router
    participant RA as ResolveStudioApp
    participant EA as EnsureStudioAppIsActive
    participant Auth as auth:sanctum
    participant MA as EnsureUserBelongsToStudioApp
    participant LOG as LogApiRequest
    participant CTRL as DynamicEntityController
    participant SVC as DynamicRecordValidator
    participant DB as Database

    Client->>Router: POST /api/visitor-management/entities/visitors
    Router->>RA: Middleware: resolve {app} = visitor-management
    RA->>DB: SELECT * FROM studio_apps WHERE namespace = 'visitor-management'
    DB-->>RA: StudioApp record
    RA-->>Router: Bind $studioApp to request
    Router->>EA: Middleware: check app status
    EA-->>Router: Status = active ✓
    Router->>Auth: Middleware: validate Bearer token
    Auth->>DB: Validate Sanctum token
    DB-->>Auth: Token valid ✓
    Router->>MA: Middleware: check user membership
    MA->>DB: SELECT from app_user_memberships WHERE user_id AND studio_app_id
    DB-->>MA: Membership active ✓
    Router->>LOG: Middleware: begin logging (record start time)
    LOG->>CTRL: Forward request
    CTRL->>SVC: Validate request body against DynamicField rules
    SVC->>DB: SELECT dynamic_fields WHERE dynamic_entity = visitors
    DB-->>SVC: Field definitions
    SVC-->>CTRL: Validated data ✓
    CTRL->>DB: INSERT INTO dynamic_records (data = {...})
    DB-->>CTRL: New record
    CTRL-->>LOG: HTTP 201 response
    LOG->>DB: INSERT INTO api_request_logs (method, path, status=201, duration_ms, redacted_payload)
    LOG-->>Client: HTTP 201 response
```

**Middleware stack breakdown:**

| Middleware | What it does | Where it lives |
|---|---|---|
| `studio-app.resolve` | Extracts `{app}` from URL, loads StudioApp | `ResolveStudioApp.php` |
| `studio-app.active` | Blocks requests if app status is not Active | `EnsureStudioAppIsActive.php` |
| `auth:sanctum` | Validates Bearer token (optional on public endpoints) | Laravel Sanctum |
| `studio-app.user` | Confirms the authenticated user belongs to this app | `EnsureUserBelongsToStudioApp.php` |
| `api.log` | Logs request + response to `api_request_logs` | `LogApiRequest.php` |

---

## 7. Filament Admin Architecture

Filament is the internal admin panel. No external users access it. It lives at `/admin/...`.

**Think of Filament like:** A powerful backoffice system where admins create apps, configure features, view logs, and monitor health — similar to the Django Admin or WordPress admin but built with Laravel components.

```mermaid
graph TB
    subgraph NAV["Filament Navigation"]
        direction TB
        APPS["Studio Apps\n(main entry point)"]
        USERS["Users"]
        CLIENTS["Client Accounts"]
    end

    subgraph WORKSPACE["App Workspace (per-app dashboard)"]
        direction TB
        WS_HDR["App Header + Status"]
        WS_URL["Base API URL"]
        WS_CHECK["Readiness Checklist"]
        WS_EP["Endpoint Preview"]
        WS_DOCS["Generated Docs"]
        WS_CURL["cURL Generator"]
        WS_TEST["Live Test Console"]
        WS_HEALTH["Health Dashboard"]
        WS_ALERT["Alert Panel"]
        WS_NOTIF["Notification Panel"]
        WS_ACTIVITY["Recent Activity"]
    end

    subgraph CONFIG["App Configuration Resources"]
        MODULES["App Modules"]
        KEYS["App Keys"]
        SETTINGS["App Settings"]
        FLAGS["Feature Flags"]
        MEMBERS["User Memberships"]
    end

    subgraph DATA["Data Resources"]
        ENTITIES["Dynamic Entities"]
        FIELDS["Dynamic Fields"]
        RECORDS["Dynamic Records"]
        MEDIA["Media Collections / Items"]
        DEVICES["Device Types / Devices / Check-ins"]
    end

    subgraph MONITOR["Monitoring Resources"]
        LOGS["API Request Logs"]
        ALERTS["Health Alerts"]
        NOTIFS["Alert Notifications"]
    end

    subgraph WIZARD["Guided Creation"]
        WIZ["Create API Wizard\n(app/Filament/Pages/CreateApiWizard.php)"]
    end

    APPS --> WORKSPACE
    APPS --> CONFIG
    APPS --> DATA
    APPS --> MONITOR
    NAV --> WIZARD
```

**Key Filament concepts used in API Studio:**

| Filament concept | How API Studio uses it |
|---|---|
| **Resource** | Each major model has a Filament Resource (list, view, create, edit, delete) |
| **Pages** | Custom pages like `AppWorkspace` and `CreateApiWizard` that are not simple CRUD |
| **Relation Managers** | Show child records inline (e.g. Keys inside a Studio App view) |
| **Schemas** | Reusable form/table definitions extracted to schema classes |
| **Policies** | Filament respects Laravel policies — admins bypass all checks via `HasAdminPolicy` trait |

---

## 8. App Workspace Architecture

The App Workspace is the most important page in the admin panel. It is the command center for a single Studio App.

**Think of the Workspace as:** A single-page dashboard that combines documentation, live testing, health monitoring, and alert management — all scoped to one Studio App.

```mermaid
graph TB
    subgraph WS["App Workspace\n(AppWorkspace.php — Filament Page)"]
        direction TB

        subgraph TOP["Header Section"]
            NAME["App Name + Status Badge"]
            BASEURL["Base API URL\n/api/{namespace}"]
            ACTIONS["Actions: Activate / Deactivate / Delete"]
        end

        subgraph READY["Readiness Checklist"]
            CHK1["✓ App Key exists"]
            CHK2["✓ Module enabled"]
            CHK3["✓ Settings configured"]
        end

        subgraph DOCS["Documentation Section"]
            EPVIEW["Endpoint Preview\n(by module)"]
            GENDOC["Generated API Guide\n(Markdown output)"]
            CURLGEN["cURL Generator\n(per endpoint)"]
        end

        subgraph TEST["Live API Test Console"]
            EPSEL["Endpoint selector"]
            TOKFIELD["Bearer token field"]
            REQBODY["Request body editor"]
            SENDREQ["Send Request button"]
            RESP["Response viewer\n(status, body, duration)"]
            LOGLINK["Matching API log entry"]
        end

        subgraph OBSERVE["Observability Section"]
            HDASH["Health Dashboard\n(metrics, error rates)"]
            HTIME["Time range selector\n(1h / 6h / 24h / 7d / 30d)"]
            ALERTPANEL["Active Health Alerts panel"]
            NOTIFPANEL["Notification History panel"]
            ACTIVITY["Recent API Activity\n(last 10 request logs)"]
        end
    end

    STUDIOAPP["StudioApp\n(loaded with all relations)"] --> WS
```

**Files involved:**

- `app/Filament/Resources/StudioApps/Pages/AppWorkspace.php` — the main page class (600+ lines)
- `resources/views/filament/resources/studio-apps/pages/app-workspace.blade.php` — the Blade template
- `app/Services/Documentation/ApiStudioApiGuideGenerator.php` — generates the docs shown on workspace

---

## 9. Guided API Creation Architecture

Phase 10J introduced a step-by-step wizard for creating a new Studio App. This makes the process beginner-friendly.

**Think of it as:** A setup wizard like Stripe's onboarding — it walks you through every required step in order, so you don't miss anything.

```mermaid
flowchart TD
    START(["Start: Create API Wizard"])

    STEP1["Step 1: App Details\n• Name\n• Namespace (URL slug)\n• Status = Draft"]
    STEP2["Step 2: Choose Features\n• Enable App Modules\n(auth, media, devices, dynamic data)"]
    STEP3["Step 3: Create API Key\n• Name\n• Abilities\n• Key shown once (plain text)"]
    STEP4["Step 4: Add App Access\n• Invite a user\n• Assign role (Admin/Editor/Viewer)"]
    STEP5["Step 5: Starter Settings\n• Base config settings\n• Optional feature flags"]
    STEP6["Step 6: First Data Model\n• Define a DynamicEntity\n• e.g. 'visitors', 'products'"]
    STEP7["Step 7: Add Fields\n• DynamicFields for the entity\n• Types: text, email, number, boolean, date, JSON"]
    STEP8["Step 8: Endpoint Preview\n• See generated API routes\n• Review enabled modules"]

    DONE(["Done: Redirect to App Workspace\n• Docs generated\n• Test console ready\n• Health monitoring active"])

    START --> STEP1 --> STEP2 --> STEP3 --> STEP4 --> STEP5 --> STEP6 --> STEP7 --> STEP8 --> DONE
```

**Files involved:**

- `app/Filament/Pages/CreateApiWizard.php` — the wizard Filament Page
- `resources/views/filament/pages/` — wizard Blade templates

---

## 10. Dynamic API / Headless CMS Architecture

The Dynamic API is one of the most powerful features of API Studio. It lets you create custom data models and API endpoints without writing code or creating database migrations.

**Think of it as:** A headless CMS engine. Like Contentful or Strapi, but built into API Studio. You define your schema in the admin panel, and the API endpoints appear automatically.

### How it works (conceptual)

1. **Admin creates a DynamicEntity** — e.g. `visitors` with `api_path = "visitors"`
2. **Admin adds DynamicFields** — e.g. `first_name (text, required)`, `email (email, required)`, `badge_number (number)`
3. **API endpoint appears automatically** — `POST /api/{app}/entities/visitors`
4. **Client submits JSON** — the system validates it against the field definitions
5. **Data is stored as JSON** — in `dynamic_records.data`, no new SQL table is created

### Dynamic API model relationships

```mermaid
erDiagram
    DynamicEntity {
        int id
        int studio_app_id
        string name
        string api_path
        string description
        string status
    }

    DynamicField {
        int id
        int dynamic_entity_id
        string name
        string label
        string type
        bool is_required
        bool is_unique
        json validation_rules
        int sort_order
    }

    DynamicRecord {
        int id
        int dynamic_entity_id
        int studio_app_id
        json data
        string status
        datetime created_at
    }

    DynamicEntity ||--o{ DynamicField : "defines schema"
    DynamicEntity ||--o{ DynamicRecord : "stores records"
```

### Dynamic API field types

| Field Type | Validation applied | Example value |
|---|---|---|
| `text` | string, max length | `"John Doe"` |
| `email` | email format | `"john@example.com"` |
| `number` | numeric | `42` |
| `boolean` | true/false | `true` |
| `date` | date format | `"2026-05-31"` |
| `json` | valid JSON | `{"extra": "data"}` |

### Dynamic API request lifecycle

```mermaid
sequenceDiagram
    participant Client as Client App
    participant CTRL as DynamicEntityController
    participant SVC as DynamicRecordValidator
    participant DB as Database

    Client->>CTRL: POST /api/{app}/entities/visitors\n{"first_name":"Jane","email":"jane@co.com"}

    CTRL->>DB: Find DynamicEntity where api_path = 'visitors' AND studio_app_id = {app}
    DB-->>CTRL: DynamicEntity record

    CTRL->>DB: Load DynamicFields for entity
    DB-->>CTRL: [first_name: text required, email: email required, badge_number: number]

    CTRL->>SVC: Validate request body against field rules
    SVC-->>CTRL: Validation passed ✓

    CTRL->>DB: INSERT dynamic_records\n(dynamic_entity_id, studio_app_id, data={"first_name":"Jane","email":"jane@co.com"})
    DB-->>CTRL: New record (id=42)

    CTRL-->>Client: HTTP 201\n{"id":42,"data":{...},"status":"published","created_at":"..."}
```

### Entity / field / record flow diagram

```mermaid
graph LR
    subgraph Admin["Admin Panel"]
        DEFENT["Define Entity\n'visitors'"]
        DEFFLD["Define Fields\nfirst_name, email, badge_number"]
    end

    subgraph Runtime["API Runtime"]
        APIEP["POST /api/{app}/entities/visitors"]
        VALID["DynamicRecordValidator\nbuilds rules from DynamicFields"]
        STORE["Store JSON in\ndynamic_records.data"]
    end

    subgraph Retrieve["Retrieval"]
        GETEP["GET /api/{app}/entities/visitors"]
        FILTER["Filter / paginate\ndynamic_records"]
        RESP["JSON response\narray of records"]
    end

    DEFENT --> DEFFLD
    DEFFLD --> APIEP
    APIEP --> VALID
    VALID --> STORE
    STORE --> FILTER
    GETEP --> FILTER --> RESP
```

**Files involved:**

- `app/Models/DynamicEntity.php`
- `app/Models/DynamicField.php`
- `app/Models/DynamicRecord.php`
- `app/Services/DynamicRecordValidator.php`
- `app/Http/Controllers/Api/DynamicEntityController.php`
- `app/Enums/DynamicFieldType.php`
- `app/Enums/DynamicRecordStatus.php`
- `app/Filament/Resources/DynamicEntities/`
- `app/Filament/Resources/DynamicFields/`
- `app/Filament/Resources/DynamicRecords/`

---

## 11. Generated API Documentation Architecture

API Studio generates human-readable API documentation on demand, directly from the current app configuration. There is no manual documentation step.

**Think of it as:** Auto-generated API docs like Swagger/OpenAPI, but displayed as readable Markdown inside the App Workspace.

### What feeds into the generated docs

```mermaid
graph LR
    subgraph Inputs["Configuration Inputs"]
        MODS["Enabled App Modules\n(auth, media, devices, entities)"]
        ENTS["Dynamic Entities\n(name, api_path)"]
        FLDS["Dynamic Fields\n(name, type, required)"]
        SETS["Public App Settings"]
        FLAGS["Feature Flags (enabled)"]
    end

    subgraph Generator["ApiStudioApiGuideGenerator"]
        GEN["app/Services/Documentation/\nApiStudioApiGuideGenerator.php"]
    end

    subgraph Outputs["Documentation Outputs"]
        EPGRP["Endpoint Groups\n(by module)"]
        REQEX["Request Body Examples\n(per endpoint)"]
        CURLX["cURL Examples\n(per endpoint)"]
        MDOC["Markdown Documentation\n(displayed in Workspace)"]
    end

    subgraph Workspace["App Workspace"]
        ENDPREV["Endpoint Preview"]
        GENDOCS["Generated Docs viewer"]
        CURLGEN["cURL Generator"]
        TESTCON["Test Console\n(preloads endpoints)"]
    end

    MODS --> GEN
    ENTS --> GEN
    FLDS --> GEN
    SETS --> GEN
    FLAGS --> GEN
    GEN --> EPGRP --> MDOC
    GEN --> REQEX --> MDOC
    GEN --> CURLX --> MDOC
    MDOC --> GENDOCS
    EPGRP --> ENDPREV
    CURLX --> CURLGEN
    EPGRP --> TESTCON
```

**Key design decision:** Docs are always generated from the live configuration. If you enable a new module, the docs update immediately on the next Workspace load. There is no manual sync step.

**Files involved:**

- `app/Services/Documentation/ApiStudioApiGuideGenerator.php`
- `app/Console/Commands/GenerateApiStudioApiGuide.php`
- `docs/document-generator.md` (feature documentation)

---

## 12. Live API Test Console Architecture

The Live API Test Console lets admins send real HTTP requests to their Studio App's API directly from the Workspace — without leaving the admin panel.

**Think of it as:** Postman built into the admin panel, pre-loaded with your app's endpoints and auth settings.

### Key design point

The test console sends requests through the **real middleware pipeline**. It is not a mock or simulation. The request goes to `APP_URL/api/{app}/...`, traverses `ResolveStudioApp`, `auth:sanctum`, `LogApiRequest`, and lands in the real controller. This means:
- You get a real API log entry
- Validation errors are real
- The response is real

```mermaid
sequenceDiagram
    participant ADMIN as Admin User (Browser)
    participant WS as AppWorkspace (Livewire)
    participant HTTP as Laravel HTTP Client
    participant MW as Middleware Pipeline
    participant CTRL as Real API Controller
    participant LOG as LogApiRequest
    participant DB as Database

    ADMIN->>WS: Select endpoint (e.g. POST /entities/visitors)
    WS->>WS: Pre-load method, path, example request body
    ADMIN->>WS: Enter Bearer token (optional)
    ADMIN->>WS: Edit request body JSON
    ADMIN->>WS: Click "Send Request"

    WS->>HTTP: POST {APP_URL}/api/{app}/entities/visitors\nAuthorization: Bearer {token}\n{...body...}

    HTTP->>MW: Real HTTP request
    MW->>CTRL: Passes through full middleware stack
    CTRL->>DB: Process real data operation
    DB-->>CTRL: Result
    CTRL-->>LOG: Response
    LOG->>DB: INSERT api_request_logs
    LOG-->>HTTP: HTTP response (status, body, headers)

    HTTP-->>WS: Response received
    WS->>DB: Find matching api_request_logs entry (by timestamp + path)
    DB-->>WS: Matched log entry (id)
    WS-->>ADMIN: Display: status code, response body, duration, link to log entry
```

**Files involved:**

- `app/Filament/Resources/StudioApps/Pages/AppWorkspace.php` (test console logic)
- `resources/views/filament/resources/studio-apps/pages/app-workspace.blade.php`
- `app/Http/Middleware/LogApiRequest.php`

---

## 13. Observability Architecture

Every API request is automatically logged. This creates a complete audit trail and the data foundation for health monitoring.

**Think of it as:** Google Analytics for your API — every call is recorded with method, path, status code, duration, and sanitized payloads.

### What gets logged

- HTTP method and path
- Status code
- Duration in milliseconds
- Sanitized request payload (sensitive fields redacted)
- Sanitized response payload (sensitive fields redacted)
- Studio App association
- User ID (if authenticated)
- Created at timestamp

### Payload redaction

The `PayloadRedactor` service automatically removes sensitive values from logged payloads before they are stored. Fields like `password`, `token`, `secret`, `key_hash` are replaced with `[REDACTED]`.

```mermaid
graph LR
    subgraph Request["Incoming Request"]
        REQ["HTTP Request\n(method, path, headers, body)"]
    end

    subgraph MW["LogApiRequest Middleware"]
        START["Record start time"]
        PROC["Pass to controller"]
        REDACT["PayloadRedactor\n(sanitize request + response)"]
        WRITE["INSERT api_request_logs"]
    end

    subgraph Storage["Database"]
        LOG["api_request_logs\n(studio_app_id, method, path,\nstatus_code, duration_ms,\nrequest_payload, response_payload)"]
    end

    subgraph Consumers["Log Consumers"]
        WS["App Workspace\n(recent activity)"]
        LOGRES["API Request Log Resource\n(searchable admin table)"]
        HEALTH["Health Dashboard\n(aggregated metrics)"]
        EVAL["AppHealthEvaluator\n(alert threshold checks)"]
        PRUNE["PruneApiRequestLogs command\n(30-day retention)"]
    end

    REQ --> START --> PROC --> REDACT --> WRITE --> LOG
    LOG --> WS
    LOG --> LOGRES
    LOG --> HEALTH
    LOG --> EVAL
    LOG --> PRUNE
```

**Files involved:**

- `app/Http/Middleware/LogApiRequest.php`
- `app/Services/PayloadRedactor.php`
- `app/Models/ApiRequestLog.php`
- `app/Filament/Resources/ApiRequestLogs/`
- `app/Console/Commands/PruneApiRequestLogs.php`

---

## 14. API Health Dashboard Architecture

The Health Dashboard aggregates API request logs into meaningful health metrics for each Studio App.

**Think of it as:** An uptime/performance dashboard like New Relic Lite, computed from your own request logs.

### Metrics computed

| Metric | How computed |
|---|---|
| Total requests | COUNT of logs in time range |
| Error rate | COUNT of 4xx/5xx / total × 100 |
| Avg response time | AVG(duration_ms) |
| Top failing endpoints | GROUP BY path, ORDER BY error count DESC |
| Slowest endpoints | GROUP BY path, ORDER BY avg duration DESC |
| Critical errors | 5xx logs |
| Recommendations | Rule-based suggestions based on above metrics |

```mermaid
graph LR
    subgraph Source["Source Data"]
        LOGS["api_request_logs\n(last N hours)"]
    end

    subgraph Compute["Health Computation\n(AppWorkspace.php methods)"]
        TOTAL["computeTotalRequests()"]
        ERRRATE["computeErrorRate()"]
        AVGDUR["computeAvgDuration()"]
        TOPFAIL["computeTopFailingEndpoints()"]
        SLOWEST["computeSlowestEndpoints()"]
        CRIT["computeCriticalErrors()"]
        RECS["generateRecommendations()"]
    end

    subgraph Display["App Workspace — Health Dashboard"]
        TIMERANGE["Time range selector\n(1h / 6h / 24h / 7d / 30d)"]
        STATCARDS["Stat cards\n(total, error%, avg ms)"]
        TABLES["Endpoint tables\n(top failing, slowest)"]
        ERRLIST["Critical error log"]
        RECPANEL["Recommendations panel"]
    end

    LOGS --> TOTAL --> STATCARDS
    LOGS --> ERRRATE --> STATCARDS
    LOGS --> AVGDUR --> STATCARDS
    LOGS --> TOPFAIL --> TABLES
    LOGS --> SLOWEST --> TABLES
    LOGS --> CRIT --> ERRLIST
    LOGS --> RECS --> RECPANEL
    TIMERANGE --> LOGS
```

**Files involved:**

- `app/Filament/Resources/StudioApps/Pages/AppWorkspace.php` (health computation methods)
- `resources/views/filament/resources/studio-apps/pages/app-workspace.blade.php`
- `docs/api-health-dashboard-phase-10f.md`

---

## 15. Health Alerts Architecture

Health Alerts automatically detect when API behavior breaches configured thresholds and create alert records.

**Think of it as:** PagerDuty Lite — but built into API Studio. When your error rate spikes or response time degrades, an alert is created automatically.

### How thresholds work

Thresholds are stored as App Settings (key-value pairs). Examples:
- `health.error_rate_threshold` = `10` (alert if error rate exceeds 10%)
- `health.response_time_threshold` = `2000` (alert if avg response > 2000ms)
- `health.min_request_count` = `20` (minimum requests before evaluating)

### Alert evaluation sequence

```mermaid
sequenceDiagram
    participant SCHED as Laravel Scheduler
    participant CMD as EvaluateApiHealth command
    participant APPS as StudioApp::all()
    participant THRESH as AppHealthThresholds
    participant EVAL as AppHealthEvaluator
    participant LOGS as ApiRequestLog
    participant ALERT as AppHealthAlert
    participant NOTIF as AppHealthAlertNotifier

    SCHED->>CMD: Run every 15 minutes
    CMD->>APPS: Load all active Studio Apps
    loop For each Studio App
        CMD->>THRESH: Load thresholds from AppSettings
        THRESH-->>CMD: Configured thresholds
        CMD->>EVAL: Evaluate health for app (last 15 min)
        EVAL->>LOGS: Query recent request logs
        LOGS-->>EVAL: Log data
        EVAL->>EVAL: Check error rate, response time,\n5xx count, validation error rate
        alt Threshold breached
            EVAL->>ALERT: CREATE AppHealthAlert\n(alert_type, level, context, status=open)
            ALERT-->>EVAL: Alert created
            EVAL->>NOTIF: Notify for alert
            NOTIF->>NOTIF: Check cooldown (was similar alert\nalready notified recently?)
            alt Cooldown not active
                NOTIF->>NOTIF: Send email / webhook
                NOTIF->>ALERT: Create AppHealthAlertNotification record
            end
        end
    end
    CMD-->>SCHED: Done
```

### Alert types and levels

| Alert Type | Level | Trigger |
|---|---|---|
| `high_error_rate` | warning / critical | Error rate > threshold |
| `high_response_time` | warning / critical | Avg ms > threshold |
| `server_errors` | critical | 5xx spike detected |
| `high_validation_errors` | warning | 422 rate > threshold |

**Files involved:**

- `app/Services/Health/AppHealthThresholds.php`
- `app/Services/Health/AppHealthEvaluator.php`
- `app/Models/AppHealthAlert.php`
- `app/Console/Commands/EvaluateApiHealth.php`
- `app/Filament/Resources/AppHealthAlerts/`
- `routes/console.php` (scheduler registration)
- `docs/api-health-alerts-phase-10g.md`

---

## 16. Alert Notification Architecture

When a health alert is created, the notification system decides whether and how to notify the configured recipients.

**Think of it as:** An alert routing system with cooldown logic — so you get paged when something breaks, but not spammed every 15 minutes.

### Notification channels

| Channel | Implementation | Phase |
|---|---|---|
| Email (immediate) | `AppHealthAlertNotifier` sends mail | Phase 10H |
| Email (digest) | `SendHealthAlertDigest` sends summary | Phase 10I |
| Webhook | `AppHealthWebhookDelivery` HTTP POST | Phase 10I |

### Notification delivery sequence

```mermaid
sequenceDiagram
    participant EVAL as AppHealthEvaluator
    participant NOTIF as AppHealthAlertNotifier
    participant SETTINGS as AppHealthNotificationSettings
    participant COOLDOWN as Cooldown Check
    participant MAILER as Laravel Mailer
    participant WEBHOOK as AppHealthWebhookDelivery
    participant DB as AppHealthAlertNotification

    EVAL->>NOTIF: notify(StudioApp, AppHealthAlert)
    NOTIF->>SETTINGS: Load notification settings from AppSettings
    SETTINGS-->>NOTIF: email address, webhook URL, cooldown period, enabled channels

    NOTIF->>COOLDOWN: Was a similar notification sent within cooldown period?
    COOLDOWN->>DB: Check recent notification records
    DB-->>COOLDOWN: No recent notification ✓

    alt Email channel enabled
        NOTIF->>MAILER: Send alert email to configured address
        MAILER-->>NOTIF: Sent ✓
        NOTIF->>DB: INSERT app_health_alert_notifications\n(channel=email, status=sent)
    end

    alt Webhook channel enabled
        NOTIF->>WEBHOOK: deliver(alert, webhookUrl, secret)
        WEBHOOK->>WEBHOOK: Build signed payload\n(HMAC-SHA256 signature)
        WEBHOOK->>WEBHOOK: POST to webhookUrl (5s timeout)
        WEBHOOK-->>NOTIF: Delivery result (status, http_code)
        NOTIF->>DB: INSERT app_health_alert_notifications\n(channel=webhook, status=sent/failed)
    end
```

### Digest email sequence

```mermaid
sequenceDiagram
    participant SCHED as Laravel Scheduler
    participant CMD as SendHealthAlertDigest
    participant APPS as StudioApp::all()
    participant SETTINGS as AppHealthNotificationSettings
    participant DEDUPE as Duplicate Check
    participant MAIL as AppHealthAlertDigestNotification
    participant DB as AppHealthAlertNotification

    SCHED->>CMD: Run hourly (and daily)
    CMD->>APPS: Load all active apps with digest enabled
    loop For each app
        CMD->>SETTINGS: Load notification settings
        SETTINGS-->>CMD: digest enabled, frequency, email address
        CMD->>DEDUPE: Was digest already sent for this period + frequency?
        DEDUPE->>DB: Check recent digest notifications
        alt Not yet sent
            CMD->>MAIL: Send digest email\n(summarize alerts by level, type, period)
            MAIL-->>CMD: Sent ✓
            CMD->>DB: INSERT notification record\n(channel=digest, status=sent)
        else Already sent
            CMD->>CMD: Skip (log "already sent")
        end
    end
```

### Retry failed notifications

If an email or webhook notification fails, it can be retried:

```mermaid
graph LR
    FAILED["AppHealthAlertNotification\n(status = failed)"]
    CMD["RetryHealthAlertNotifications\ncommand"]
    FILTER["Filter by app / channel / status"]
    RETRY["Re-deliver email or webhook"]
    UPDATE["Update notification status\n(sent / failed)"]

    CMD --> FILTER --> FAILED --> RETRY --> UPDATE
```

**Files involved:**

- `app/Services/Health/AppHealthAlertNotifier.php`
- `app/Services/Health/AppHealthNotificationSettings.php`
- `app/Services/Health/AppHealthWebhookDelivery.php`
- `app/Notifications/Health/AppHealthAlertDigestNotification.php`
- `app/Console/Commands/SendHealthAlertDigest.php`
- `app/Console/Commands/RetryHealthAlertNotifications.php`
- `app/Models/AppHealthAlertNotification.php`
- `app/Filament/Resources/AppHealthAlertNotifications/`
- `docs/api-health-alert-notifications-phase-10h.md`
- `docs/alert-digest-webhook-phase-10i.md`

---

## 17. SaaS / Client Foundation Architecture

API Studio is structured to support multi-tenant SaaS operations, where each business (Client Account) owns one or more Studio Apps.

**Current status:** The data structure is fully in place. Billing execution, real custom-domain routing, and full tenancy enforcement are intentionally deferred.

**Think of it as:** The scaffolding of a SaaS platform. The buildings are going up (data models exist, relationships are defined), but the billing counter and domain routing are not yet open for business.

```mermaid
erDiagram
    ClientAccount {
        int id
        string name
        string slug
        string status
        datetime trial_ends_at
    }

    ClientUserMembership {
        int id
        int client_account_id
        int user_id
        string role
        string status
    }

    SubscriptionPlan {
        int id
        string name
        string slug
        int max_apps
        int max_api_keys
        string status
    }

    ClientSubscription {
        int id
        int client_account_id
        int subscription_plan_id
        string status
        datetime starts_at
        datetime ends_at
    }

    ClientDomain {
        int id
        int client_account_id
        string domain
        string status
    }

    ClientSmtpConfig {
        int id
        int client_account_id
        string host
        int port
        string username
        string status
    }

    StudioApp {
        int id
        int client_account_id
        string name
        string namespace
        string status
    }

    ClientAccount ||--o{ ClientUserMembership : "has members"
    ClientAccount ||--o{ ClientSubscription : "has subscriptions"
    ClientAccount ||--o{ ClientDomain : "has domains"
    ClientAccount ||--o{ ClientSmtpConfig : "has SMTP configs"
    ClientAccount ||--o{ StudioApp : "owns apps"
    SubscriptionPlan ||--o{ ClientSubscription : "used by"
```

### Ownership hierarchy

```mermaid
graph TB
    PLATFORM["API Studio Platform\n(single Laravel installation)"]
    CLIENT["Client Account\n(e.g. Acme Corp)"]
    APP1["Studio App\n(visitor-management)"]
    APP2["Studio App\n(employee-directory)"]
    USER1["User: admin@acme.com\n(ClientUserMembership: Admin)"]
    USER2["User: dev@acme.com\n(AppUserMembership: Editor)"]

    PLATFORM --> CLIENT
    CLIENT --> APP1
    CLIENT --> APP2
    CLIENT --> USER1
    APP1 --> USER2
    APP2 --> USER2
```

**Levels of access:**

| Level | Model | What it controls |
|---|---|---|
| **Platform Admin** | `User` + Spatie role `admin` | Access to all Filament resources |
| **Client Member** | `ClientUserMembership` | Access to client account settings |
| **App Member** | `AppUserMembership` | API access for a specific Studio App |

---

## 18. Security Architecture

API Studio applies security at multiple layers. No single point of failure can expose all data.

```mermaid
graph TB
    subgraph External["External Boundary"]
        CLIENT["API Consumer\n(Mobile / PWA / Kiosk)"]
    end

    subgraph Layer1["Layer 1: App Resolution"]
        RA["ResolveStudioApp\n• Namespace must exist\n• Must resolve to a valid app"]
    end

    subgraph Layer2["Layer 2: App Status"]
        EA["EnsureStudioAppIsActive\n• App must be Active (not suspended/draft)\n• Status endpoint exempt"]
    end

    subgraph Layer3["Layer 3: Authentication"]
        SANCTUM["auth:sanctum\n• Bearer token in Authorization header\n• Token hashed in DB (key_hash never exposed)\n• Raw key shown only once at creation"]
    end

    subgraph Layer4["Layer 4: App Membership"]
        MA["EnsureUserBelongsToStudioApp\n• User must have active membership\n• Membership scoped to the specific app"]
    end

    subgraph Layer5["Layer 5: Data Isolation"]
        SCOPE["All queries scoped by studio_app_id\n• Models use app-scoped relationships\n• No cross-app data leakage"]
    end

    subgraph Layer6["Layer 6: Payload Safety"]
        REDACT["PayloadRedactor\n• Sensitive fields stripped before logging\n• password, token, secret, key_hash redacted"]
    end

    subgraph Admin["Admin Boundary"]
        POLICY["Laravel Policies\n• HasAdminPolicy trait\n• Spatie RBAC roles\n• Filament respects policies"]
        PRIVATE["Private settings\n• is_encrypted flag for sensitive settings\n• Webhook secrets, SMTP passwords never surfaced in API"]
    end

    CLIENT --> Layer1 --> Layer2 --> Layer3 --> Layer4 --> Layer5 --> Layer6
    Admin --> POLICY
    Admin --> PRIVATE
```

### Security controls summary

| Control | Implementation |
|---|---|
| App data isolation | All models scoped to `studio_app_id` |
| API key hashing | `key_hash` stored, raw key shown once |
| Sanctum token auth | Laravel Sanctum with app-scoped abilities |
| Membership enforcement | `EnsureUserBelongsToStudioApp` middleware |
| Payload redaction | `PayloadRedactor` on all logged payloads |
| Webhook security | HMAC-SHA256 signature on webhook delivery |
| Media privacy | `MediaVisibility` enum (public/private/internal) |
| Admin RBAC | Spatie permissions + Laravel Policies |
| Encrypted settings | `is_encrypted` flag on sensitive `AppSetting` records |

---

## 19. Database Relationship Diagrams

The full database is split into four focused diagrams for readability.

### 19a. Core Platform ERD

```mermaid
erDiagram
    User {
        int id
        string name
        string email
        string password
    }

    StudioApp {
        int id
        int client_account_id
        string name
        string namespace
        string status
    }

    AppModule {
        int id
        int studio_app_id
        string name
        bool is_enabled
    }

    AppKey {
        int id
        int studio_app_id
        string name
        string key_hash
        string abilities
        datetime last_used_at
    }

    AppUserMembership {
        int id
        int studio_app_id
        int user_id
        string role
        string status
    }

    AppSetting {
        int id
        int studio_app_id
        string key
        string value
        bool is_public
        bool is_encrypted
    }

    FeatureFlag {
        int id
        int studio_app_id
        string name
        bool is_enabled
    }

    StudioApp ||--o{ AppModule : "has"
    StudioApp ||--o{ AppKey : "has"
    StudioApp ||--o{ AppUserMembership : "has"
    StudioApp ||--o{ AppSetting : "has"
    StudioApp ||--o{ FeatureFlag : "has"
    User ||--o{ AppUserMembership : "joins via"
```

### 19b. Dynamic API ERD

```mermaid
erDiagram
    StudioApp {
        int id
        string namespace
    }

    DynamicEntity {
        int id
        int studio_app_id
        string name
        string api_path
        string status
    }

    DynamicField {
        int id
        int dynamic_entity_id
        string name
        string type
        bool is_required
        bool is_unique
        json validation_rules
        int sort_order
    }

    DynamicRecord {
        int id
        int dynamic_entity_id
        int studio_app_id
        json data
        string status
    }

    MediaCollection {
        int id
        int studio_app_id
        string name
        string visibility
    }

    MediaItem {
        int id
        int media_collection_id
        int studio_app_id
        string filename
        string path
        string mime_type
        int size_bytes
    }

    DeviceType {
        int id
        int studio_app_id
        string name
        string category
    }

    Device {
        int id
        int studio_app_id
        int device_type_id
        string identifier
        string status
        string trust_level
    }

    DeviceCheckIn {
        int id
        int device_id
        int studio_app_id
        json metadata
    }

    StudioApp ||--o{ DynamicEntity : "defines"
    StudioApp ||--o{ DynamicRecord : "stores"
    StudioApp ||--o{ MediaCollection : "owns"
    StudioApp ||--o{ MediaItem : "owns"
    StudioApp ||--o{ DeviceType : "has"
    StudioApp ||--o{ Device : "manages"
    DynamicEntity ||--o{ DynamicField : "defines"
    DynamicEntity ||--o{ DynamicRecord : "stores"
    MediaCollection ||--o{ MediaItem : "contains"
    DeviceType ||--o{ Device : "classifies"
    Device ||--o{ DeviceCheckIn : "logs"
```

### 19c. Observability & Health ERD

```mermaid
erDiagram
    StudioApp {
        int id
        string namespace
    }

    ApiRequestLog {
        int id
        int studio_app_id
        int user_id
        string method
        string path
        int status_code
        int duration_ms
        json request_payload
        json response_payload
        datetime created_at
    }

    AppHealthAlert {
        int id
        int studio_app_id
        string alert_type
        string level
        string status
        json context
        datetime resolved_at
    }

    AppHealthAlertNotification {
        int id
        int studio_app_id
        int app_health_alert_id
        string channel
        string status
        json payload
        datetime sent_at
    }

    StudioApp ||--o{ ApiRequestLog : "logs"
    StudioApp ||--o{ AppHealthAlert : "tracks"
    StudioApp ||--o{ AppHealthAlertNotification : "sends"
    AppHealthAlert ||--o{ AppHealthAlertNotification : "triggers"
```

### 19d. SaaS / Client ERD

```mermaid
erDiagram
    ClientAccount {
        int id
        string name
        string slug
        string status
        datetime trial_ends_at
    }

    SubscriptionPlan {
        int id
        string name
        int max_apps
        int max_api_keys
        string status
    }

    ClientSubscription {
        int id
        int client_account_id
        int subscription_plan_id
        string status
        datetime starts_at
        datetime ends_at
    }

    ClientUserMembership {
        int id
        int client_account_id
        int user_id
        string role
        string status
    }

    ClientDomain {
        int id
        int client_account_id
        string domain
        string status
    }

    ClientSmtpConfig {
        int id
        int client_account_id
        string host
        int port
        string username
        string status
    }

    StudioApp {
        int id
        int client_account_id
        string name
        string namespace
    }

    User {
        int id
        string name
        string email
    }

    ClientAccount ||--o{ ClientSubscription : "subscribes"
    ClientAccount ||--o{ ClientUserMembership : "has members"
    ClientAccount ||--o{ ClientDomain : "has domains"
    ClientAccount ||--o{ ClientSmtpConfig : "has SMTP"
    ClientAccount ||--o{ StudioApp : "owns"
    SubscriptionPlan ||--o{ ClientSubscription : "used by"
    User ||--o{ ClientUserMembership : "joins via"
```

---

## 20. Visitor Management SaaS Example

The Visitor Management SaaS use case illustrates how all of API Studio's features work together in a real-world scenario.

**Scenario:** A facilities management company wants a digital visitor check-in system for their office reception desks, backed by a mobile app for pre-registration.

### How they'd set it up in API Studio

| Step | Action |
|---|---|
| 1 | Create a Studio App: `visitor-management` |
| 2 | Enable modules: auth, media, devices, dynamic data |
| 3 | Create an API key for the PWA |
| 4 | Create a second API key for the kiosk |
| 5 | Define Dynamic Entities: `visitors`, `hosts`, `visits`, `invitations`, `consents` |
| 6 | Define fields for each entity |
| 7 | Create a Media Collection: `visitor-documents` (PDFs, photos) |
| 8 | Create Device Types: `reception-kiosk`, `tablet-kiosk`, `security-desk` |
| 9 | Register devices via API |

### Architecture diagram for the visitor management example

```mermaid
graph TB
    subgraph Clients["Client Apps"]
        PWA["Visitor Pre-registration PWA\n(mobile browser)"]
        KIOSK["Reception Kiosk\n(tablet device)"]
        SEC["Security Desk App\n(desktop browser)"]
    end

    subgraph API["API Studio — visitor-management app"]
        AUTH["/api/visitor-management/auth/*\nAuth endpoints"]
        ENTS["/api/visitor-management/entities/*\nDynamic entity CRUD"]
        MEDIA["/api/visitor-management/media/*\nDocument/photo uploads"]
        DEVICE["/api/visitor-management/devices/*\nKiosk check-in"]
    end

    subgraph Data["Dynamic Data Models"]
        VISITORS["DynamicEntity: visitors\nfields: first_name, last_name, email, phone, company"]
        HOSTS["DynamicEntity: hosts\nfields: name, department, email"]
        VISITS["DynamicEntity: visits\nfields: visitor_id, host_id, check_in_at, purpose"]
        CONSENTS["DynamicEntity: consents\nfields: visitor_id, type, signed_at"]
    end

    subgraph Media["Media"]
        BADGES["MediaCollection: badge-photos"]
        DOCS["MediaCollection: consent-pdfs"]
    end

    subgraph Devices["Devices"]
        KIOSK_DEV["Device: reception-kiosk-01\nDeviceType: reception-kiosk"]
    end

    subgraph Observe["Observability"]
        LOGS["API Request Logs\n(every check-in call)"]
        HEALTH["Health Dashboard\n(check-in error rate)"]
        ALERTS["Health Alerts\n• 5xx spike\n• High 422 validation errors\n• Slow media uploads"]
        NOTIF["Notifications\n• Email on critical alerts\n• Hourly digest"]
    end

    PWA --> AUTH
    PWA --> ENTS
    KIOSK --> DEVICE
    KIOSK --> ENTS
    KIOSK --> MEDIA
    SEC --> ENTS
    SEC --> MEDIA

    ENTS --> VISITORS
    ENTS --> HOSTS
    ENTS --> VISITS
    ENTS --> CONSENTS
    MEDIA --> BADGES
    MEDIA --> DOCS
    DEVICE --> KIOSK_DEV

    API --> LOGS --> HEALTH --> ALERTS --> NOTIF
```

### Example API flows for visitor check-in

**1. Pre-registration (PWA)**
```
POST /api/visitor-management/auth/register      → create user account
POST /api/visitor-management/entities/visitors  → create visitor record
POST /api/visitor-management/entities/visits    → create visit invitation
POST /api/visitor-management/media              → upload consent PDF
```

**2. Kiosk check-in**
```
POST /api/visitor-management/devices/check-in       → kiosk heartbeat
GET  /api/visitor-management/entities/visits        → load pending visits
PUT  /api/visitor-management/entities/visits/{id}   → update check-in time
POST /api/visitor-management/media                  → capture badge photo
```

**3. Health monitoring**
- Every API call is logged
- If kiosk gets 10+ validation errors in 15 minutes → alert created
- If response time exceeds threshold → warning alert
- Operations team gets email digest every hour with summary

---

## 21. Deployment / Runtime Architecture

API Studio runs as a standard Laravel application. Here is what the runtime environment looks like.

graph TB
    subgraph Internet ["Internet / LAN"]
        CLIENTS["API Consumers<br>(PWA, Mobile, Kiosk, Desktop)"]
        ADMINBROWSER["Admin Browser<br>(Platform Admin)"]
        EMAILRECIP["Email Recipient"]
        WEBHOOKREC["Webhook Receiver"]
    end

    subgraph Server ["Application Server"]
        NGINX["Web Server<br>(Nginx / Apache)"]
        PHP["PHP 8.3 FPM"]
        LARAVEL["Laravel 13 Application"]
        SCHED["Laravel Scheduler<br>(cron: * * * * *)"]
        QUEUE["Queue Worker (optional)<br>Laravel Horizon / queue:work"]
        TELESCOPE["Laravel Telescope<br>(local/debug only)"]
    end

    subgraph Storage ["Storage Layer"]
        MYSQL["MySQL Database<br>(all app data)"]
        FILES["Filesystem / S3<br>(media uploads)"]
        CACHE["Cache<br>(Redis / file)"]
    end

    subgraph Mail ["Mail"]
        SMTP["SMTP Server<br>(configured via .env)"]
    end

    CLIENTS -->|"HTTPS /api/{app}/..."| NGINX
    ADMINBROWSER -->|"HTTPS /admin/..."| NGINX
    NGINX --> PHP --> LARAVEL
    LARAVEL --> MYSQL
    LARAVEL --> FILES
    LARAVEL --> CACHE
    SCHED -->|"every 15 min: api-health:evaluate"| LARAVEL
    SCHED -->|"every hour: api-health:send-digest"| LARAVEL
    SCHED -->|"daily: api-logs:prune"| LARAVEL
    LARAVEL --> SMTP --> EMAILRECIP
    LARAVEL --> WEBHOOKREC

### Important runtime notes

| Item | Notes |
|---|---|
| `APP_URL` | Must be set correctly — the Live Test Console uses it to send real requests |
| **Scheduler** | Must run `php artisan schedule:run` every minute via cron |
| **Queue** | Optional — no jobs are queued by default, but future email/webhook delivery may use queues |
| **Telescope** | Only enabled in local/debug mode — not for production |
| **Storage** | Media uploads use `storage/app/public` by default — configure S3 for production |
| **Pint** | Code formatter — run `vendor/bin/pint` before committing PHP changes |

### Scheduler schedule

| Command | Schedule | Purpose |
|---|---|---|
| `api-health:evaluate` | Every 15 minutes | Check all apps for threshold breaches |
| `api-health:send-digest` | Hourly + Daily | Send health summary emails |
| `api-logs:prune` | Daily | Remove logs older than 30 days |

---

## 22. Current Limitations and Future Architecture

These items are intentionally deferred. They are documented here so future contributors understand the decisions.

```mermaid
graph LR
    subgraph Current["Current Architecture (Phases 0–10K)"]
        C1["Filament-only admin UI"]
        C2["Markdown docs in Workspace"]
        C3["SaaS structure (no billing execution)"]
        C4["Email + webhook notifications"]
        C5["JSON dynamic records"]
        C6["App-scoped data isolation"]
        C7["MySQL-based log analytics"]
    end

    subgraph Future["Future Architecture (Deferred)"]
        F1["Docusaurus public docs portal"]
        F2["Postman / OpenAPI export"]
        F3["Stripe billing execution"]
        F4["Real custom-domain routing"]
        F5["Per-client SMTP delivery"]
        F6["Slack / PagerDuty integrations"]
        F7["Public status page"]
        F8["Workflow / event engine"]
        F9["Plugin marketplace"]
        F10["High-volume telemetry (ClickHouse)"]
        F11["Robotics / command system"]
        F12["Full tenancy package (e.g. Tenancy for Laravel)"]
    end

    Current --> Future
```

### Deferred items explained

| Deferred item | Why deferred |
|---|---|
| **Docusaurus** | Docs live in the Workspace for now — public docs portal is next phase |
| **OpenAPI/Postman export** | Requires schema normalization work — deferred until docs are stable |
| **Billing execution** | Stripe integration requires business decisions — structure is in place |
| **Custom domain routing** | Requires DNS infrastructure — `ClientDomain` table is the placeholder |
| **Per-client SMTP** | `ClientSmtpConfig` table exists — sending logic not yet wired |
| **Slack / PagerDuty** | Alert channels are designed to be extensible — email and webhook first |
| **Public status page** | Requires public routing and design — deferred |
| **Workflow engine** | Complex feature — needs dedicated design phase |
| **Plugin marketplace** | Requires plugin SDK — future architecture decision |
| **High-volume telemetry** | MySQL is sufficient for current scale — ClickHouse/Timescale when needed |
| **Full tenancy package** | App-scoped isolation handles current needs without a tenancy package |

---

## 23. Architecture Decision Records

These are brief records of significant architecture decisions and why they were made.

### ADR-1: App-scoped architecture over a tenancy package

**Decision:** Use `studio_app_id` foreign keys for data isolation instead of a tenancy package like `stancl/tenancy`.

**Why:** API Studio's isolation unit is the Studio App, not a database tenant. Multiple Studio Apps can belong to the same client account. A tenancy package would enforce one schema per tenant, which doesn't match the multi-app-per-client model. App-scoped foreign keys give the flexibility to query across apps (for admin views, health aggregation) while maintaining isolation at the application layer.

**How it works:** Every table that stores app-specific data has a `studio_app_id` column. The `ResolveStudioApp` middleware binds the correct app to every API request. Admin policies use `HasAdminPolicy` to bypass restrictions for platform admins.

---

### ADR-2: JSON-based DynamicRecords instead of dynamic SQL tables

**Decision:** Store dynamic entity records as JSON in `dynamic_records.data`, not as dynamically created SQL tables.

**Why:** Creating SQL tables at runtime requires DDL statements and breaks standard migration workflows. It also makes backup, schema versioning, and multi-tenancy significantly more complex. JSON columns in MySQL 8 are well-supported, queryable with JSON path expressions, and require no DDL for new entity types. The trade-off is that you cannot use foreign key constraints on dynamic data — which is acceptable at this scale.

**How it works:** `DynamicField` records define the schema. `DynamicRecordValidator` generates Laravel validation rules from those fields at request time. Records are stored as JSON. No migration is needed to add a new entity or field.

---

### ADR-3: Filament-only admin UI

**Decision:** Use Filament (v4) as the only admin interface. No separate SPA frontend.

**Why:** Building and maintaining a custom SPA admin (React/Vue) would require a separate codebase, API versioning, and frontend deployment pipeline. Filament provides a full-featured, Laravel-native admin UI with policies, tables, forms, and custom pages — at a fraction of the development cost. The App Workspace custom page demonstrates that complex UI is achievable within Filament.

---

### ADR-4: Generated docs live in the Workspace first

**Decision:** API documentation is generated dynamically and displayed in the App Workspace, not exported to a static site.

**Why:** In the current phase, the primary consumers of documentation are developers using the admin panel. Keeping docs in the Workspace means they are always in sync with the current configuration — no manual publishing step. A Docusaurus-based public portal is planned for a future phase.

---

### ADR-5: Alert notifications are app-scoped

**Decision:** Each Studio App has its own notification settings (email address, webhook URL, cooldown, digest frequency).

**Why:** Different apps are owned by different clients or teams. A visitor management app and an employee directory app should alert different people. App-scoped settings, stored in `AppSetting` records, allow each app to have its own notification routing without a separate notification config table.

---

### ADR-6: Public API behavior kept stable

**Decision:** Architecture documentation and admin UI phases (10A–10K) must not change public API behavior.

**Why:** External client apps (PWAs, kiosks, mobile apps) depend on the API contract. Breaking changes require versioning and coordinated client updates. Admin-side improvements should be transparent to API consumers.

---

## 24. Key Files and Responsibilities

### Backend / API

| File | Responsibility |
|---|---|
| `routes/api.php` | Defines all `/api/{app}/...` routes with middleware groups |
| `routes/console.php` | Registers scheduled commands (health eval, digest, prune) |
| `app/Http/Middleware/ResolveStudioApp.php` | Extracts `{app}` namespace from URL, loads StudioApp |
| `app/Http/Middleware/EnsureStudioAppIsActive.php` | Blocks requests if app is not Active |
| `app/Http/Middleware/EnsureUserBelongsToStudioApp.php` | Validates user's app membership |
| `app/Http/Middleware/LogApiRequest.php` | Logs every API request/response with timing |
| `app/Http/Controllers/Api/AppAuthController.php` | Register, login, logout, me endpoints |
| `app/Http/Controllers/Api/AppConfigController.php` | Status, settings, feature-flags endpoints |
| `app/Http/Controllers/Api/DynamicEntityController.php` | CRUD for dynamic entity records |
| `app/Http/Controllers/Api/MediaController.php` | Upload, retrieve, update, delete media |
| `app/Http/Controllers/Api/DeviceController.php` | Device register, check-in, profile |
| `app/Http/Controllers/Api/MediaCollectionController.php` | List/retrieve media collections |
| `app/Services/DynamicRecordValidator.php` | Builds Laravel validation rules from DynamicFields |
| `app/Services/PayloadRedactor.php` | Strips sensitive values from logged payloads |
| `app/Services/Documentation/ApiStudioApiGuideGenerator.php` | Generates Markdown API docs from app config |

### Filament / Admin

| File | Responsibility |
|---|---|
| `app/Filament/Resources/StudioApps/StudioAppResource.php` | Core Studio App resource (CRUD + relation managers) |
| `app/Filament/Resources/StudioApps/Pages/AppWorkspace.php` | The main per-app dashboard (workspace, test console, health) |
| `app/Filament/Pages/CreateApiWizard.php` | Step-by-step API creation wizard |
| `app/Filament/Resources/DynamicEntities/DynamicEntityResource.php` | Data Model builder UI |
| `app/Filament/Resources/DynamicFields/DynamicFieldResource.php` | Field definition UI |
| `app/Filament/Resources/DynamicRecords/DynamicRecordResource.php` | Record management UI |
| `app/Filament/Resources/ApiRequestLogs/ApiRequestLogResource.php` | Searchable API log browser |
| `app/Filament/Resources/AppHealthAlerts/AppHealthAlertResource.php` | Health alert viewer |
| `app/Filament/Resources/AppHealthAlertNotifications/AppHealthAlertNotificationResource.php` | Notification history viewer |
| `app/Filament/Resources/StudioApps/Pages/DataModelBuilder.php` | Dynamic data model builder page |

### Services

| File | Responsibility |
|---|---|
| `app/Services/Health/AppHealthThresholds.php` | Reads threshold values from AppSettings |
| `app/Services/Health/AppHealthEvaluator.php` | Evaluates request logs against thresholds, creates alerts |
| `app/Services/Health/AppHealthAlertNotifier.php` | Routes alerts to email/webhook, enforces cooldowns |
| `app/Services/Health/AppHealthNotificationSettings.php` | Loads per-app notification preferences from settings |
| `app/Services/Health/AppHealthWebhookDelivery.php` | Delivers signed webhook payloads with HMAC-SHA256 |

### Commands

| Command | Schedule | Responsibility |
|---|---|---|
| `api-logs:prune` | Daily | Delete request logs older than 30 days |
| `api-health:evaluate` | Every 15 min | Evaluate health for all active apps, create alerts |
| `api-health:send-digest` | Hourly + Daily | Send health alert digest emails |
| `app/Console/Commands/RetryHealthAlertNotifications.php` | Manual / on-demand | Retry failed email/webhook notifications |
| `app/Console/Commands/AssignAdminRole.php` | Manual | Assign Spatie admin role to a user |
| `app/Console/Commands/GenerateApiStudioApiGuide.php` | Manual | Generate API documentation via CLI |

### Models

| Model | Table | Key relationships |
|---|---|---|
| `StudioApp` | `studio_apps` | Has many of almost everything |
| `AppModule` | `app_modules` | Belongs to StudioApp |
| `AppKey` | `app_keys` | Belongs to StudioApp; key_hash only |
| `AppUserMembership` | `app_user_memberships` | Belongs to StudioApp + User |
| `AppSetting` | `app_settings` | Belongs to StudioApp; some encrypted |
| `FeatureFlag` | `feature_flags` | Belongs to StudioApp |
| `DynamicEntity` | `dynamic_entities` | Belongs to StudioApp; has fields + records |
| `DynamicField` | `dynamic_fields` | Belongs to DynamicEntity |
| `DynamicRecord` | `dynamic_records` | Belongs to DynamicEntity + StudioApp; data is JSON |
| `ApiRequestLog` | `api_request_logs` | Belongs to StudioApp; payloads are redacted JSON |
| `AppHealthAlert` | `app_health_alerts` | Belongs to StudioApp; has many notifications |
| `AppHealthAlertNotification` | `app_health_alert_notifications` | Belongs to StudioApp + AppHealthAlert |
| `MediaCollection` | `media_collections` | Belongs to StudioApp; has many items |
| `MediaItem` | `media_items` | Belongs to MediaCollection + StudioApp |
| `Device` | `devices` | Belongs to StudioApp + DeviceType; has check-ins |
| `DeviceType` | `device_types` | Belongs to StudioApp; classifies devices |
| `DeviceCheckIn` | `device_check_ins` | Belongs to Device + StudioApp |
| `ClientAccount` | `client_accounts` | Has many StudioApps + members |
| `ClientUserMembership` | `client_user_memberships` | Belongs to ClientAccount + User |
| `SubscriptionPlan` | `subscription_plans` | Has many ClientSubscriptions |
| `ClientSubscription` | `client_subscriptions` | Belongs to ClientAccount + SubscriptionPlan |
| `ClientDomain` | `client_domains` | Belongs to ClientAccount |
| `ClientSmtpConfig` | `client_smtp_configs` | Belongs to ClientAccount |

---

*This document was generated as part of Phase 10K — Application Architecture & System Diagrams.*  
*It covers the API Studio application as built through Phase 10J.*  
*No backend behavior was changed in the creation of this document.*
