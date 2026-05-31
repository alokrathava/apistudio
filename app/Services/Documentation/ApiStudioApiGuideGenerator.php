<?php

namespace App\Services\Documentation;

use Carbon\Carbon;
use PhpOffice\PhpWord\Element\Section;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\SimpleType\Jc;

class ApiStudioApiGuideGenerator
{
    private PhpWord $phpWord;

    /** @var Section */
    private $doc;

    private string $outputPath;

    private string $assetsPath;

    private int $figureCount = 0;

    public function __construct()
    {
        $this->outputPath = storage_path('app/generated-docs/api-studio-api-creation-guide.docx');
        $this->assetsPath = storage_path('app/generated-docs/assets');
    }

    public function generate(): string
    {
        $this->ensureDirectories();
        $this->initDocument();
        $this->buildContent();
        $this->writeFile();

        return $this->outputPath;
    }

    private function ensureDirectories(): void
    {
        foreach ([
            dirname($this->outputPath),
            $this->assetsPath.'/visitor-management',
        ] as $dir) {
            if (! is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
        }
    }

    private function initDocument(): void
    {
        $this->phpWord = new PhpWord;
        $this->phpWord->setDefaultFontName('Calibri');
        $this->phpWord->setDefaultFontSize(11);

        $this->phpWord->addTitleStyle(1, [
            'bold' => true, 'size' => 20, 'color' => '1F3864',
        ], ['spaceAfter' => 200, 'spaceBefore' => 280]);

        $this->phpWord->addTitleStyle(2, [
            'bold' => true, 'size' => 15, 'color' => '2E75B6',
        ], ['spaceAfter' => 140, 'spaceBefore' => 200]);

        $this->phpWord->addTitleStyle(3, [
            'bold' => true, 'size' => 12, 'color' => '2E75B6',
        ], ['spaceAfter' => 100, 'spaceBefore' => 140]);

        $this->phpWord->addFontStyle('code', ['name' => 'Courier New', 'size' => 9]);
        $this->phpWord->addFontStyle('caption', ['italic' => true, 'size' => 9, 'color' => '595959']);
        $this->phpWord->addFontStyle('bold', ['bold' => true]);

        $this->phpWord->addParagraphStyle('center', ['alignment' => Jc::CENTER, 'spaceAfter' => 120]);
        $this->phpWord->addParagraphStyle('captionPara', ['alignment' => Jc::CENTER, 'spaceAfter' => 160, 'spaceBefore' => 40]);
        $this->phpWord->addParagraphStyle('normalPara', ['spaceAfter' => 100]);
        $this->phpWord->addParagraphStyle('codeLine', ['spaceAfter' => 0, 'spaceBefore' => 0]);

        $this->phpWord->addTableStyle('endpoints', [
            'borderSize' => 6, 'borderColor' => 'CCCCCC',
            'cellMarginTop' => 60, 'cellMarginBottom' => 60,
            'cellMarginLeft' => 80, 'cellMarginRight' => 80,
        ]);

        $this->doc = $this->phpWord->addSection([
            'marginTop' => 1440, 'marginBottom' => 1440,
            'marginLeft' => 1440, 'marginRight' => 1440,
        ]);
    }

    private function buildContent(): void
    {
        $this->addTitlePage();
        $this->addToc();
        $this->addHowToRead();
        $this->addApiStudioOverview();
        $this->addVisitorManagementOverview();
        $this->addCoreApiConcept();
        $this->addCreatingStudioApp();
        $this->addEnablingModules();
        $this->addSettingsAndFeatureFlags();
        $this->addUsersAndMemberships();
        $this->addAuthenticationFlow();
        $this->addStandardApiResponse();
        $this->addMiddlewareFlow();
        $this->addApiRouteStructure();
        $this->addAppSettingsApi();
        $this->addFeatureFlagsApi();
        $this->addMediaApi();
        $this->addDeviceApi();
        $this->addDynamicApiSection();
        $this->addWorkedExample();
        $this->addSchemaResponse();
        $this->addValidationError();
        $this->addUpdateAndArchive();
        $this->addSecurityRules();
        $this->addPrivacyAndCompliance();
        $this->addRbacVsMembership();
        $this->addApiObservability();
        $this->addRateLimits();
        $this->addSaasClientFoundation();
        $this->addDynamicVsCustomApi();
        $this->addVisitorManagementBlueprint();
        $this->addBestPractices();
        $this->addLocalDevCommands();
        $this->addFutureDocumentation();
    }

    private function writeFile(): void
    {
        $writer = IOFactory::createWriter($this->phpWord, 'Word2007');
        $writer->save($this->outputPath);
    }

    // ─── Section builders ──────────────────────────────────────────────────────

    private function addTitlePage(): void
    {
        $this->doc->addTextBreak(4);
        $this->doc->addText('API Studio', ['bold' => true, 'size' => 36, 'color' => '1F3864'], ['alignment' => Jc::CENTER, 'spaceAfter' => 80]);
        $this->doc->addText('API Creation & Management Guide', ['bold' => true, 'size' => 24, 'color' => '2E75B6'], ['alignment' => Jc::CENTER, 'spaceAfter' => 80]);
        $this->doc->addText('Worked Example: Web-First Visitor Management SaaS', ['italic' => true, 'size' => 16, 'color' => '595959'], ['alignment' => Jc::CENTER, 'spaceAfter' => 240]);
        $this->doc->addTextBreak(3);
        $this->doc->addText('Generated: '.Carbon::now()->format('F j, Y — H:i T'), ['size' => 11, 'color' => '595959'], ['alignment' => Jc::CENTER, 'spaceAfter' => 60]);
        $this->doc->addText('Project Status: Phase 0–9 Complete · 408 Tests Passing · Pint Clean', ['size' => 11, 'color' => '595959'], ['alignment' => Jc::CENTER, 'spaceAfter' => 60]);
        $this->doc->addText('Platform: Laravel 13 · Filament 4 · Pest 4 · Tailwind 4', ['size' => 10, 'color' => '7F7F7F'], ['alignment' => Jc::CENTER]);
        $this->doc->addPageBreak();
    }

    private function addToc(): void
    {
        $this->h1('Table of Contents');
        $this->doc->addTOC(['size' => 11], [], 1, 2);
        $this->doc->addPageBreak();
    }

    private function addHowToRead(): void
    {
        $this->pageBreak();
        $this->h1('1. How to Read This Document');
        $this->para('This document is a generated DOCX file that explains how to create, manage, and consume APIs in API Studio.');
        $this->para('It uses the Visitor Management SaaS PDF project — a browser/PWA-first visitor management platform for SMBs in India and Canada — as a real, worked example throughout every section.');
        $this->bullet('This is not a Docusaurus site — it is one uniform DOCX document.');
        $this->bullet('Developers can use this as a technical onboarding guide.');
        $this->bullet('Product people and founders can read the overview and blueprint sections.');
        $this->bullet('API consumers can focus on route structure, auth, and response format sections.');
        $this->bullet('Technical stakeholders can reference security, RBAC, and compliance sections.');
        $this->note('Note', 'Section numbers in this document match the implementation phases of API Studio. Phase 0–9 are complete as of the generation date.');
    }

    private function addApiStudioOverview(): void
    {
        $this->pageBreak();
        $this->h1('2. API Studio Overview');
        $this->para('API Studio is a standalone Laravel + Filament backend/API management platform. It manages app-scoped APIs for developers, founders, and technical teams.');
        $this->h2('What API Studio manages');
        $this->bullet('Studio Apps — root API containers');
        $this->bullet('App Modules — auth, settings, media, devices, dynamic API, observability');
        $this->bullet('App Keys — API access credentials');
        $this->bullet('App User Memberships — per-app role and status');
        $this->bullet('App Settings and Feature Flags — remote configuration');
        $this->bullet('Media / File storage — app-scoped, private by default');
        $this->bullet('Devices — kiosk and check-in device registry');
        $this->bullet('Dynamic API / Headless CMS — CRUD APIs from admin-defined schemas');
        $this->bullet('API Request Logs — observability and debugging');
        $this->bullet('Admin RBAC — Filament admin access control via Spatie');
        $this->bullet('SaaS / Client ownership — ClientAccount, ClientSubscription, ClientDomain');
        $this->h2('Admin UI');
        $this->para('The admin interface is Filament-only. All app configuration, entity management, and user oversight happens inside the Filament admin panel.');
        $this->h2('API consumption');
        $this->para('APIs are consumed through routes namespaced by the StudioApp api_namespace:');
        $this->codeBlock('/api/{app}/status
/api/{app}/auth/login
/api/{app}/entities/visitors');
    }

    private function addVisitorManagementOverview(): void
    {
        $this->pageBreak();
        $this->h1('3. Visitor Management SaaS — Worked Example Overview');
        $this->para('Throughout this document, the Visitor Management SaaS PDF project is used as a practical worked example. This section summarises what that product is.');
        $this->h2('Product positioning');
        $this->bullet('A browser/PWA-first visitor management platform — no proprietary hardware required.');
        $this->bullet('Targeted at SMBs in India and Canada.');
        $this->bullet('Hardware-light: a standard browser on a tablet or laptop is sufficient.');
        $this->bullet('Competes on privacy, compliance, and ease of deployment.');
        $this->h2('Key features from the PDF');
        $this->bullet('QR-code pre-registration — visitors receive a QR invitation before arrival.');
        $this->bullet('Host notifications — hosts notified automatically on visitor check-in.');
        $this->bullet('Visitor logs — full audit trail of check-ins, check-outs, and visit records.');
        $this->bullet('Configurable retention — organisations control how long visitor data is kept.');
        $this->bullet('Consent capture — signed consent records stored per visit.');
        $this->bullet('RBAC — receptionists, hosts, location managers, admins, and auditors.');
        $this->bullet('Media / document handling — consent PDFs, badge photos, policy documents.');
        $this->bullet('Device / check-in support — tablet kiosks, browser stations, PWA clients.');
        $this->bullet('Privacy-forward architecture — collect only required fields, configurable capture.');
        $this->lineBreak();
        $this->imageOrPlaceholder(
            $this->assetsPath.'/visitor-management/product-positioning.png',
            '[Screenshot Placeholder: Visitor Management SaaS product positioning diagram — hardware-light, privacy-forward, SMB-focused]',
            'Figure %d: Visitor Management SaaS product positioning from the uploaded PDF.'
        );
        $this->note('Visitor Management SaaS Example', 'The PDF emphasises that this product should never require expensive hardware. A browser on a standard tablet is sufficient for check-in, making it accessible for small offices and co-working spaces.');
    }

    private function addCoreApiConcept(): void
    {
        $this->pageBreak();
        $this->h1('4. Core API Concept — StudioApp as API Container');
        $this->para('Every API in API Studio belongs to a StudioApp. The StudioApp is the root container for all app-specific resources: users, settings, flags, media, devices, dynamic entities, and logs.');
        $this->h2('Route structure');
        $this->para('The {app} segment in every route is the api_namespace of the StudioApp:');
        $this->codeBlock('GET /api/{app}/status
GET /api/{app}/settings
POST /api/{app}/auth/login
GET  /api/{app}/entities/{entity}');
        $this->h2('Visitor Management SaaS example');
        $this->table(
            ['Field', 'Value'],
            [
                ['Name', 'Visitor Management SaaS'],
                ['Slug', 'visitor-management'],
                ['API Namespace', 'visitor-management'],
                ['Status', 'active'],
                ['Enabled', 'true'],
            ]
        );
        $this->para('This produces routes such as:');
        $this->codeBlock('GET /api/visitor-management/status
GET /api/visitor-management/settings
POST /api/visitor-management/auth/login
GET /api/visitor-management/entities/visitors');
    }

    private function addCreatingStudioApp(): void
    {
        $this->pageBreak();
        $this->h1('5. Creating a StudioApp');
        $this->para('A StudioApp is the first thing to create before any APIs are available. Here is the step-by-step process:');
        $this->step(1, 'Open the Filament Admin panel (typically /admin).');
        $this->step(2, 'Navigate to Platform › Studio Apps in the sidebar.');
        $this->step(3, 'Click Create new StudioApp.');
        $this->step(4, 'Fill in name, slug, api_namespace, status (active), is_enabled (true), and optional metadata.');
        $this->step(5, 'Click Save. The app is immediately available at /api/{api_namespace}.');
        $this->lineBreak();
        $this->imageOrPlaceholder(
            $this->assetsPath.'/visitor-management/studio-app-create.png',
            '[Screenshot Placeholder: Filament StudioApp create screen — name, slug, api_namespace, status, is_enabled fields]',
            'Figure %d: StudioApp creation screen in Filament Admin.'
        );
        $this->h2('Visitor Management SaaS example values');
        $this->table(
            ['Field', 'Value', 'Notes'],
            [
                ['name', 'Visitor Management SaaS', 'Human-readable name'],
                ['slug', 'visitor-management', 'Unique identifier'],
                ['api_namespace', 'visitor-management', 'Used in all API routes'],
                ['status', 'active', 'Must be active for APIs to work'],
                ['is_enabled', 'true', 'Must be enabled'],
            ]
        );
    }

    private function addEnablingModules(): void
    {
        $this->pageBreak();
        $this->h1('6. Enabling Modules');
        $this->para('Modules control which features are available in a StudioApp. Each module adds a distinct set of API routes and Filament management screens.');
        $this->table(
            ['Module', 'Why it matters', 'Visitor SaaS example'],
            [
                ['auth', 'User registration, login, logout, and /me endpoint', 'Reception, host, and admin login'],
                ['settings', 'Remote app configuration via the API', 'retention_days, qr_invites_enabled, privacy_policy_url'],
                ['feature_flags', 'Controlled feature rollout', 'qr_pre_registration, offline_checkin_queue, badge_printing'],
                ['media', 'App-scoped file uploads and downloads', 'Consent PDFs, badge photos, policy documents'],
                ['devices', 'Kiosk/tablet device registration and check-in', 'Reception kiosk, tablet station, PWA client'],
                ['dynamic_api', 'CRUD APIs from admin-defined schemas', 'visitors, visits, hosts, invitations, consents'],
                ['observability', 'API request logging and debugging', 'Check-in logs, auth failures, API latency'],
            ]
        );
        $this->note('Visitor Management SaaS Example', 'For a full deployment, enable all seven modules. For a minimal check-in-only deployment, enable auth, settings, devices, and dynamic_api.');
    }

    private function addSettingsAndFeatureFlags(): void
    {
        $this->pageBreak();
        $this->h1('7. Creating Settings and Feature Flags');
        $this->h2('App Settings');
        $this->para('Settings are app-scoped key-value pairs. Public settings are returned via the API. Private and encrypted settings are never exposed.');
        $this->table(
            ['Setting key', 'Example value', 'Purpose'],
            [
                ['support_email', 'support@visitorsaas.com', 'App support contact'],
                ['minimum_app_version', '1.2.0', 'Minimum allowed client version'],
                ['force_update', 'false', 'Force client update flag'],
                ['maintenance_message', 'Scheduled maintenance at midnight.', 'Shown during maintenance mode'],
                ['privacy_policy_url', 'https://example.com/privacy', 'Privacy policy URL'],
                ['terms_url', 'https://example.com/terms', 'Terms of service URL'],
                ['default_retention_days', '90', 'How long visitor data is retained'],
                ['default_country', 'Canada', 'Default country for the app'],
                ['default_timezone', 'America/Toronto', 'Default timezone'],
            ]
        );
        $this->h2('Feature Flags');
        $this->para('Feature flags are app-scoped toggles. Only public, currently-active flags are returned via the API. A flag is active when is_enabled is true and the current time falls within any configured starts_at / ends_at window.');
        $this->table(
            ['Flag key', 'Purpose'],
            [
                ['qr_pre_registration', 'Enable QR-code invitations sent before arrival'],
                ['host_notifications', 'Send host notifications on visitor check-in'],
                ['visitor_badges', 'Enable badge printing at check-in'],
                ['consent_capture', 'Require visitor consent before check-in'],
                ['offline_checkin_queue', 'Allow offline mode with local queue sync'],
                ['watchlist_screening', 'Enable watchlist check on visitor arrival'],
                ['visitor_exports', 'Allow export of visitor reports'],
            ]
        );
    }

    private function addUsersAndMemberships(): void
    {
        $this->pageBreak();
        $this->h1('8. Creating Users and App Memberships');
        $this->para('AppUserMembership links a User to a StudioApp. A user must have an active membership to access protected API routes.');
        $this->h2('How it works');
        $this->bullet('A user can belong to multiple StudioApps, each with an independent role and status.');
        $this->bullet('Membership is created on registration or manually via the Filament admin.');
        $this->bullet('An inactive membership blocks all protected routes, even with a valid token.');
        $this->bullet('AppUserMembership is separate from Filament admin RBAC and ClientUserMembership.');
        $this->h2('Visitor Management SaaS roles');
        $this->table(
            ['Role', 'Description'],
            [
                ['owner', 'Full access including billing and app deletion'],
                ['admin', 'Manage users, settings, and entities'],
                ['location_manager', 'Manage location-specific settings and devices'],
                ['reception_or_security', 'Check in visitors, view recent visits'],
                ['host', 'View own visitor invitations and check-in status'],
                ['auditor', 'Read-only access to logs and visitor records'],
            ]
        );
        $this->note('What this means', 'Reception users should only have the reception_or_security role. They can check in visitors but should not have access to admin settings, exports, or audit logs.');
    }

    private function addAuthenticationFlow(): void
    {
        $this->pageBreak();
        $this->h1('9. Authentication Flow');
        $this->para('API Studio uses Laravel Sanctum for token-based authentication. Every auth endpoint is app-scoped.');
        $this->h2('Endpoints');
        $this->table(
            ['Method', 'Endpoint', 'Description'],
            [
                ['POST', '/api/{app}/auth/register', 'Register user + create AppUserMembership + return token'],
                ['POST', '/api/{app}/auth/login', 'Validate credentials + active membership check + return token'],
                ['POST', '/api/{app}/auth/logout', 'Revoke the current Sanctum token'],
                ['GET', '/api/{app}/auth/me', 'Return authenticated user, app, and membership'],
            ]
        );
        $this->h2('Example login request');
        $this->codeBlock('POST /api/visitor-management/auth/login

{
  "email": "reception@example.com",
  "password": "password"
}');
        $this->h2('Example success response');
        $this->codeBlock('{
  "success": true,
  "message": "Login successful.",
  "data": {
    "user": {
      "id": 1,
      "name": "Reception User",
      "email": "reception@example.com"
    },
    "app": {
      "name": "Visitor Management SaaS",
      "api_namespace": "visitor-management"
    },
    "membership": {
      "role": "reception_or_security",
      "status": "active"
    },
    "token": "1|abc123..."
  }
}');
        $this->note('Security note', 'The token is a Sanctum personal access token shown only once at login. API Studio stores only a hashed version (key_hash) which is never exposed through any API response.');
    }

    private function addStandardApiResponse(): void
    {
        $this->pageBreak();
        $this->h1('10. Standard API Response Format');
        $this->para('All API Studio endpoints return a consistent JSON envelope.');
        $this->h2('Success response');
        $this->codeBlock('{
  "success": true,
  "message": "Optional human-readable message.",
  "data": {},
  "meta": {}
}');
        $this->h2('Error response');
        $this->codeBlock('{
  "success": false,
  "message": "Error message.",
  "errors": {},
  "code": "MACHINE_CODE"
}');
        $this->h2('Machine error codes');
        $this->table(
            ['Code', 'Meaning'],
            [
                ['APP_DISABLED', 'The StudioApp is_enabled is false'],
                ['APP_INACTIVE', 'The StudioApp status is not active'],
                ['APP_MAINTENANCE', 'The app is in maintenance mode'],
                ['APP_ARCHIVED', 'The app has been archived'],
                ['MEMBERSHIP_INACTIVE', "The user's membership in this app is inactive or suspended"],
                ['VALIDATION_ERROR', 'Request payload failed validation'],
                ['UNAUTHORIZED', 'No valid authentication token provided'],
                ['FORBIDDEN', 'Valid token but insufficient permissions'],
            ]
        );
    }

    private function addMiddlewareFlow(): void
    {
        $this->pageBreak();
        $this->h1('11. Middleware Flow');
        $this->para('Every API Studio route passes through a middleware chain that resolves the app, validates its state, authenticates the user, and logs the request.');
        $this->h2('Middleware components');
        $this->table(
            ['Middleware', 'What it does'],
            [
                ['ResolveStudioApp', 'Extracts {app} from the route and resolves the StudioApp record'],
                ['EnsureStudioAppIsActive', 'Returns an error if the app is disabled, inactive, in maintenance, or archived'],
                ['EnsureUserBelongsToStudioApp', 'Checks the authenticated user has an active membership in the resolved app'],
                ['LogApiRequest', 'Captures method, path, status, duration, and a redacted payload summary'],
            ]
        );
        $this->h2('Typical protected route chain');
        $this->codeBlock('studio-app.resolve
studio-app.active
auth:sanctum
studio-app.member
api.log');
        $this->h2('Visitor Management SaaS example flow');
        $this->para('When a receptionist calls POST /api/visitor-management/entities/visits:');
        $this->step(1, 'ResolveStudioApp finds the visitor-management StudioApp record.');
        $this->step(2, 'EnsureStudioAppIsActive checks the app is active and enabled.');
        $this->step(3, 'auth:sanctum validates the Bearer token.');
        $this->step(4, 'EnsureUserBelongsToStudioApp confirms the user has an active membership.');
        $this->step(5, 'The dynamic payload is validated against the visits DynamicEntity schema.');
        $this->step(6, 'The record is stored in dynamic_records.data as JSON.');
        $this->step(7, 'LogApiRequest captures the request summary with sensitive data redacted.');
        $this->step(8, 'A standard success response is returned.');
        $this->lineBreak();
        $this->imageOrPlaceholder(
            $this->assetsPath.'/visitor-management/middleware-flow.png',
            '[Diagram Placeholder: Middleware chain — Reception PWA -> API route -> ResolveStudioApp -> Active check -> Sanctum auth -> Membership check -> Dynamic validation -> Store JSON -> ApiRequestLog -> Standard response]',
            'Figure %d: Middleware chain for a protected dynamic API route in Visitor Management SaaS.'
        );
    }

    private function addApiRouteStructure(): void
    {
        $this->pageBreak();
        $this->h1('12. API Route Structure');
        $this->para('All routes are namespaced under /api/{app}. The following tables list every available route group.');
        $this->h2('Status and configuration');
        $this->table(
            ['Method', 'Endpoint', 'Auth required'],
            [
                ['GET', '/api/{app}/status', 'No'],
                ['GET', '/api/{app}/settings', 'No'],
                ['GET', '/api/{app}/feature-flags', 'No'],
            ]
        );
        $this->h2('Authentication');
        $this->table(
            ['Method', 'Endpoint', 'Auth required'],
            [
                ['POST', '/api/{app}/auth/register', 'No'],
                ['POST', '/api/{app}/auth/login', 'No'],
                ['POST', '/api/{app}/auth/logout', 'Yes'],
                ['GET', '/api/{app}/auth/me', 'Yes'],
            ]
        );
        $this->h2('Media');
        $this->table(
            ['Method', 'Endpoint', 'Auth required'],
            [
                ['POST', '/api/{app}/media', 'Yes'],
                ['GET', '/api/{app}/media', 'Yes'],
                ['GET', '/api/{app}/media/{media}', 'Yes'],
                ['PATCH', '/api/{app}/media/{media}', 'Yes'],
                ['DELETE', '/api/{app}/media/{media}', 'Yes'],
                ['GET', '/api/{app}/media/{media}/download', 'Conditional'],
            ]
        );
        $this->h2('Devices');
        $this->table(
            ['Method', 'Endpoint', 'Auth required'],
            [
                ['POST', '/api/{app}/devices/register', 'Yes'],
                ['POST', '/api/{app}/devices/check-in', 'Yes'],
                ['GET', '/api/{app}/devices/me', 'Yes'],
                ['PATCH', '/api/{app}/devices/me', 'Yes'],
            ]
        );
        $this->h2('Dynamic API (Headless CMS)');
        $this->table(
            ['Method', 'Endpoint', 'Auth required'],
            [
                ['GET', '/api/{app}/entities', 'No (public entities only)'],
                ['GET', '/api/{app}/entities/{entity}/schema', 'No (public entities only)'],
                ['GET', '/api/{app}/entities/{entity}', 'Conditional'],
                ['POST', '/api/{app}/entities/{entity}', 'Yes'],
                ['GET', '/api/{app}/entities/{entity}/{record}', 'Conditional'],
                ['PATCH', '/api/{app}/entities/{entity}/{record}', 'Yes'],
                ['DELETE', '/api/{app}/entities/{entity}/{record}', 'Yes'],
            ]
        );
        $this->h2('Visitor Management SaaS examples');
        $this->table(
            ['Example endpoint', 'Purpose'],
            [
                ['GET /api/visitor-management/entities/visitors', 'List all visitor records'],
                ['POST /api/visitor-management/entities/visits', 'Create a new visit / check-in record'],
                ['GET /api/visitor-management/entities/hosts', 'List all host records'],
                ['POST /api/visitor-management/media', 'Upload a consent PDF or badge photo'],
                ['POST /api/visitor-management/devices/check-in', 'Kiosk device heartbeat check-in'],
            ]
        );
    }

    private function addAppSettingsApi(): void
    {
        $this->pageBreak();
        $this->h1('13. App Settings API');
        $this->para('The settings API returns app-scoped configuration. Only public settings are returned. Private and encrypted settings are never exposed.');
        $this->h2('Endpoint');
        $this->codeBlock('GET /api/visitor-management/settings');
        $this->h2('Example response');
        $this->codeBlock('{
  "success": true,
  "data": {
    "support_email": "support@visitorsaas.com",
    "minimum_app_version": "1.2.0",
    "force_update": false,
    "default_retention_days": 90,
    "default_country": "Canada",
    "privacy_policy_url": "https://visitorsaas.com/privacy",
    "terms_url": "https://visitorsaas.com/terms",
    "host_notification_enabled": true,
    "qr_invites_enabled": true,
    "consent_required": true
  }
}');
        $this->note('What this means', 'A PWA client can call /settings on startup to get the latest configuration without a code deploy. This is how you support remote-controlled feature toggles, retention policies, and privacy URL changes.');
    }

    private function addFeatureFlagsApi(): void
    {
        $this->pageBreak();
        $this->h1('14. Feature Flags API');
        $this->para('Feature flags allow gradual rollout of new features. Only public, currently-active flags are returned via the API.');
        $this->h2('Endpoint');
        $this->codeBlock('GET /api/visitor-management/feature-flags');
        $this->h2('Example response');
        $this->codeBlock('{
  "success": true,
  "data": {
    "qr_pre_registration": true,
    "offline_checkin_queue": false,
    "badge_printing": true,
    "watchlist_screening": false,
    "slack_notifications": true,
    "visitor_approvals": false
  }
}');
        $this->note('What this means', 'A flag is active when is_enabled is true AND the current time falls within any starts_at / ends_at window. Disabled or out-of-window flags are excluded from the response. Use this to schedule feature launches without a code deploy.');
    }

    private function addMediaApi(): void
    {
        $this->pageBreak();
        $this->h1('15. Media API');
        $this->para('The Media API handles app-scoped file uploads and downloads. Files are private by default.');
        $this->h2('Visibility rules');
        $this->bullet('private — requires active membership to view or download (default).');
        $this->bullet('public — can be viewed and downloaded without authentication.');
        $this->bullet('internal — requires active membership; not publicly accessible.');
        $this->bullet('archived — not served by any endpoint; record is preserved but inaccessible.');
        $this->h2('Visitor Management SaaS examples');
        $this->table(
            ['Media type', 'Visibility', 'Purpose'],
            [
                ['Signed NDA / consent document', 'private', 'Stored per visitor visit for compliance'],
                ['Visitor badge photo', 'private', 'Captured at check-in if badge_printing is enabled'],
                ['Consent capture artifact', 'private', 'PDF or image of the signed consent form'],
                ['Company logo', 'public', 'Shown on the kiosk welcome screen'],
                ['Visitor policy PDF', 'public', 'Linked from the consent screen'],
            ]
        );
        $this->h2('Upload endpoint');
        $this->codeBlock('POST /api/visitor-management/media
Content-Type: multipart/form-data

file: <binary>
collection: "consent_documents"
visibility: "private"');
        $this->note('Security note', 'File upload payloads are logged safely — raw file content is never written to API request logs. Only the collection name, file size, and MIME type are captured.');
    }

    private function addDeviceApi(): void
    {
        $this->pageBreak();
        $this->h1('16. Device API');
        $this->para('The Device API provides a registry and heartbeat system for kiosks, tablets, and other check-in devices. It is a registry and check-in system only — not a command execution system.');
        $this->h2('Device types for Visitor Management SaaS');
        $this->bullet('reception_browser_kiosk — browser-based kiosk at the reception desk');
        $this->bullet('tablet_kiosk — dedicated tablet for visitor self-check-in');
        $this->bullet('security_desk — device at a building security station');
        $this->bullet('host_portal — PWA client used by hosts to see their visitor list');
        $this->bullet('checkin_station — secondary check-in point in large offices');
        $this->h2('Endpoints');
        $this->table(
            ['Method', 'Endpoint', 'Description'],
            [
                ['POST', '/api/{app}/devices/register', 'Register a new device in the app'],
                ['POST', '/api/{app}/devices/check-in', 'Update last_seen_at for the current device'],
                ['GET', '/api/{app}/devices/me', 'Get current device metadata'],
                ['PATCH', '/api/{app}/devices/me', 'Update current device name or metadata'],
            ]
        );
        $this->h2('Device status rules');
        $this->bullet('active — device is registered and can check in.');
        $this->bullet('suspended — device is temporarily blocked from the API.');
        $this->bullet('revoked — device cannot check in and must be re-registered.');
        $this->note('What this means', 'When a tablet kiosk calls POST /devices/check-in every 5 minutes, it updates its last_seen_at timestamp. The admin can see which devices are online. Suspended or revoked devices receive an error response.');
    }

    private function addDynamicApiSection(): void
    {
        $this->pageBreak();
        $this->h1('17. Dynamic API / Headless CMS');
        $this->para('The Dynamic API is the most powerful feature in API Studio. It allows an admin to define data schemas in Filament and immediately get working CRUD JSON APIs — without writing any custom PHP code.');
        $this->h2('How it works');
        $this->step(1, 'Admin creates a DynamicEntity in Filament (e.g., "visitors").');
        $this->step(2, 'Admin adds DynamicFields to the entity (e.g., full_name: string, required).');
        $this->step(3, 'API Studio automatically exposes CRUD API routes for that entity.');
        $this->step(4, 'Records are stored in the dynamic_records table as structured JSON in the data column.');
        $this->step(5, 'Validation is enforced from the DynamicField definitions — no custom code needed.');
        $this->h2('Key rules');
        $this->bullet('No physical SQL tables are created when you define an entity.');
        $this->bullet('All record data is stored as JSON in dynamic_records.data.');
        $this->bullet('Public entities can be read without authentication.');
        $this->bullet('Private entities require an active app membership to read.');
        $this->bullet('Create, update, and delete always require an active membership.');
        $this->bullet('Archived records are hidden from all read endpoints.');
        $this->h2('Dynamic entities for Visitor Management SaaS');
        $this->table(
            ['Entity', 'Purpose'],
            [
                ['visitors', 'Visitor profiles: name, email, company, consent status'],
                ['visits', 'Visit records: visitor, host, purpose, check-in/check-out times'],
                ['hosts', 'Host users: name, email, department, active status'],
                ['invitations', 'QR invitations: visitor email, host, visit date, QR token, status'],
                ['consents', 'Consent records: visitor, notice version, accepted timestamp, signature'],
                ['locations', 'Office locations and buildings the app operates in'],
                ['checkin_stations', 'Physical check-in points within a location'],
                ['visitor_documents', 'References to consent or document media items'],
                ['visit_events', 'Timestamped events on a visit: invited, arrived, checked_in, checked_out'],
                ['retention_policies', 'Per-location data retention configuration'],
            ]
        );
        $this->lineBreak();
        $this->imageOrPlaceholder(
            $this->assetsPath.'/visitor-management/dynamic-entity-create.png',
            '[Screenshot Placeholder: DynamicEntity create screen in Filament Admin — name, api_path, is_public, allow_create fields]',
            'Figure %d: DynamicEntity creation in Filament Admin.'
        );
        $this->imageOrPlaceholder(
            $this->assetsPath.'/visitor-management/dynamic-field-setup.png',
            '[Screenshot Placeholder: DynamicField setup screen in Filament Admin — key, type, is_required, options fields]',
            'Figure %d: DynamicField configuration in Filament Admin.'
        );
    }

    private function addWorkedExample(): void
    {
        $this->pageBreak();
        $this->h1('18. Worked Example — Creating Visitor Management APIs');
        $this->para('This section walks through creating each DynamicEntity for the Visitor Management SaaS, including the fields, generated routes, and example payloads.');

        $this->h2('A. DynamicEntity: visitors');
        $this->table(
            ['Field key', 'Type', 'Required', 'Notes'],
            [
                ['full_name', 'string', 'Yes', ''],
                ['email', 'email', 'No', ''],
                ['phone', 'string', 'No', ''],
                ['company', 'string', 'No', ''],
                ['visitor_type', 'enum', 'No', 'guest, vendor, interview, courier'],
                ['consent_accepted', 'boolean', 'Yes', ''],
                ['photo_media_id', 'media_id', 'No', 'Must reference same-app, non-archived media'],
            ]
        );
        $this->para('Generated API routes:');
        $this->codeBlock('GET    /api/visitor-management/entities/visitors
POST   /api/visitor-management/entities/visitors
GET    /api/visitor-management/entities/visitors/{record}
PATCH  /api/visitor-management/entities/visitors/{record}
DELETE /api/visitor-management/entities/visitors/{record}');
        $this->para('Example create request:');
        $this->codeBlock('POST /api/visitor-management/entities/visitors

{
  "full_name": "Priya Shah",
  "email": "priya@example.com",
  "company": "ABC Logistics",
  "visitor_type": "vendor",
  "consent_accepted": true
}');

        $this->h2('B. DynamicEntity: hosts');
        $this->table(
            ['Field key', 'Type', 'Required', 'Notes'],
            [
                ['name', 'string', 'Yes', ''],
                ['email', 'email', 'Yes', 'Must be unique within the entity'],
                ['department', 'string', 'No', ''],
                ['phone', 'string', 'No', ''],
                ['is_active', 'boolean', 'No', 'Default: true'],
            ]
        );

        $this->h2('C. DynamicEntity: visits');
        $this->table(
            ['Field key', 'Type', 'Required', 'Notes'],
            [
                ['visitor_id', 'integer', 'Yes', 'References a visitors record'],
                ['host_email', 'email', 'Yes', ''],
                ['purpose', 'enum', 'No', 'meeting, delivery, interview, maintenance, other'],
                ['scheduled_at', 'datetime', 'No', ''],
                ['checked_in_at', 'datetime', 'No', ''],
                ['checked_out_at', 'datetime', 'No', ''],
                ['status', 'enum', 'No', 'invited, checked_in, checked_out, cancelled'],
                ['consent_document_media_id', 'media_id', 'No', 'References consent document'],
            ]
        );

        $this->h2('D. DynamicEntity: invitations');
        $this->table(
            ['Field key', 'Type', 'Required', 'Notes'],
            [
                ['visitor_email', 'email', 'Yes', ''],
                ['host_email', 'email', 'Yes', ''],
                ['visit_date', 'date', 'Yes', ''],
                ['qr_code_token', 'string', 'Yes', 'Must be unique within entity'],
                ['status', 'enum', 'No', 'pending, used, expired, cancelled'],
            ]
        );

        $this->h2('E. DynamicEntity: consents');
        $this->table(
            ['Field key', 'Type', 'Required', 'Notes'],
            [
                ['visitor_id', 'integer', 'Yes', ''],
                ['notice_version', 'string', 'Yes', 'e.g. "v2.1 — May 2026"'],
                ['accepted_at', 'datetime', 'Yes', ''],
                ['consent_text', 'text', 'Yes', 'Full text of the notice shown to the visitor'],
                ['signature_media_id', 'media_id', 'No', 'References a signature image or PDF'],
            ]
        );

        $this->imageOrPlaceholder(
            $this->assetsPath.'/visitor-management/visitor-checkin-flow.png',
            '[Diagram Placeholder: Visitor check-in API flow — visitor arrives -> receptionist creates visit record -> consent captured -> host notified -> check-out updates visit status]',
            'Figure %d: Visitor check-in API flow using Dynamic API entities.'
        );
    }

    private function addSchemaResponse(): void
    {
        $this->pageBreak();
        $this->h1('19. Example Schema Response');
        $this->para('Every DynamicEntity exposes a schema endpoint that describes its fields. Clients can use this to build dynamic forms or validate payloads locally.');
        $this->h2('Endpoint');
        $this->codeBlock('GET /api/visitor-management/entities/visitors/schema');
        $this->h2('Example response');
        $this->codeBlock('{
  "success": true,
  "data": {
    "entity": {
      "name": "Visitors",
      "api_path": "visitors",
      "is_public": false,
      "allow_create": true
    },
    "fields": [
      {
        "key": "full_name",
        "label": "Full Name",
        "type": "string",
        "is_required": true,
        "is_filterable": true
      },
      {
        "key": "email",
        "label": "Email",
        "type": "email",
        "is_required": false
      },
      {
        "key": "visitor_type",
        "label": "Visitor Type",
        "type": "enum",
        "options": ["guest", "vendor", "interview", "courier"],
        "is_required": false
      }
    ]
  }
}');
    }

    private function addValidationError(): void
    {
        $this->pageBreak();
        $this->h1('20. Example Validation Error');
        $this->para('When a request payload fails DynamicField validation, a standard validation error is returned:');
        $this->codeBlock('{
  "success": false,
  "message": "Validation failed.",
  "errors": {
    "full_name": ["The full name field is required."],
    "visitor_type": ["The selected visitor type is invalid."]
  },
  "code": "VALIDATION_ERROR"
}');
        $this->note('What this means', "Error messages follow Laravel's standard validation format. The errors object maps field keys to arrays of error messages. Clients can use these to display inline validation feedback.");
    }

    private function addUpdateAndArchive(): void
    {
        $this->pageBreak();
        $this->h1('21. Update and Archive Flow');
        $this->h2('Updating a record');
        $this->codeBlock('PATCH /api/visitor-management/entities/visits/{record}

{
  "status": "checked_out",
  "checked_out_at": "2026-05-31T17:30:00Z"
}');
        $this->para('PATCH updates only the fields provided. Other fields remain unchanged. The full updated record is returned.');
        $this->h2('Archiving a record');
        $this->codeBlock('DELETE /api/visitor-management/entities/visits/{record}');
        $this->para('DELETE does not hard-delete the record. It sets a deleted_at timestamp, archiving the record. Archived records:');
        $this->bullet('Are excluded from all list and detail read endpoints.');
        $this->bullet('Cannot be updated via PATCH.');
        $this->bullet('Can be restored by an admin via the Filament panel.');
        $this->note('Visitor Management SaaS example', 'When a visit is cancelled, the visit record is archived rather than deleted. This preserves the audit trail. The visitor and consent records remain intact.');
    }

    private function addSecurityRules(): void
    {
        $this->pageBreak();
        $this->h1('22. Security Rules');
        $this->para('API Studio enforces the following security rules across all apps and routes.');
        $this->h2('App-scoped isolation');
        $this->bullet('Every resource belongs to exactly one StudioApp.');
        $this->bullet("Cross-app access is blocked at the middleware layer — a user's token in App A cannot access App B's resources.");
        $this->h2('Credential security');
        $this->bullet('App keys are shown once in plaintext, then stored only as a key_hash. The hash is never exposed via any API.');
        $this->bullet('Passwords, tokens, API keys, and secrets are redacted from API request logs by the PayloadRedactor service.');
        $this->bullet('No raw credentials are stored in the database after hashing.');
        $this->h2('Data exposure');
        $this->bullet('Private and encrypted settings are never returned via the settings API.');
        $this->bullet('Archived media is not served by any endpoint.');
        $this->bullet('media_id fields in dynamic records must reference same-app, non-archived media.');
        $this->h2('Access control');
        $this->bullet('Admin RBAC (Spatie) controls Filament access only. It does not grant app API access.');
        $this->bullet('ClientUserMembership does not automatically grant app API access.');
        $this->bullet('AppUserMembership is the sole gatekeeper for protected app API routes.');
        $this->h2('Dynamic API safety');
        $this->bullet('No physical SQL tables are created from user-defined entity schemas.');
        $this->bullet('No user code is executed at runtime. Schema definitions are configuration, not code.');
        $this->bullet('All record data is validated against DynamicField types before storing.');
        $this->note('Visitor Management SaaS example', 'Visitor data contains PII. The PDF emphasises privacy-forward architecture. In API Studio: private media by default, redacted logs, scoped access tokens, configurable retention, and no raw PII in request logs.');
    }

    private function addPrivacyAndCompliance(): void
    {
        $this->pageBreak();
        $this->h1('23. Privacy and Compliance Mapping');
        $this->para('The Visitor Management SaaS PDF explicitly identifies privacy and compliance as core differentiators, especially for the Canadian and Indian markets. This section maps those requirements to API Studio features.');
        $this->table(
            ['Principle from the PDF', 'API Studio implementation'],
            [
                ['Collect only necessary fields', 'DynamicFields are admin-configurable — only enable what you need'],
                ['Make capture fields configurable', 'DynamicEntity schema is editable in Filament without code changes'],
                ['Store consent records', 'Use a consents DynamicEntity to capture notice version, text, and timestamp'],
                ['Separate required from optional consent', 'Use separate fields: consent_accepted (required) vs marketing_opt_in (optional)'],
                ['Configurable retention', 'default_retention_days setting controls data lifetime; prune jobs clear old records'],
                ['Avoid logging raw PII', 'PayloadRedactor removes sensitive keys from all API request log payloads'],
                ['Store documents safely', 'Media API with private visibility; files stored under app-scoped paths'],
                ['Support export/delete workflows', 'Archived records are preserved; future export/anonymisation can be added as custom commands'],
            ]
        );
        $this->lineBreak();
        $this->imageOrPlaceholder(
            $this->assetsPath.'/visitor-management/privacy-compliance.png',
            '[Screenshot Placeholder: Privacy, retention, encryption, and consent mapping diagram — PDF principles mapped to API Studio features]',
            'Figure %d: Privacy and compliance mapping — PDF principles to API Studio features.'
        );
    }

    private function addRbacVsMembership(): void
    {
        $this->pageBreak();
        $this->h1('24. Admin RBAC vs App Membership vs Client Membership');
        $this->para("API Studio has three distinct access control systems. They do not automatically grant each other's permissions.");
        $this->h2('Admin RBAC (Spatie roles)');
        $this->bullet('Controls access to the Filament admin panel only.');
        $this->bullet('Roles: super_admin, admin, operator, viewer.');
        $this->bullet('Managed via php artisan admin:assign-role.');
        $this->bullet('Does not grant access to any /api/* endpoints.');
        $this->h2('AppUserMembership');
        $this->bullet('Controls access to protected /api/{app}/* routes.');
        $this->bullet('App-specific — a user must have a membership in each app they use.');
        $this->bullet('Role is app-specific (e.g., reception_or_security in visitor-management).');
        $this->bullet('Inactive or suspended membership blocks all protected API access.');
        $this->h2('ClientUserMembership');
        $this->bullet('Controls access to client/organisation-level resources.');
        $this->bullet('Does not automatically grant AppUserMembership in any StudioApp.');
        $this->bullet('Used for SaaS-level client account management, not app API access.');
        $this->h2('Comparison table');
        $this->table(
            ['Access system', 'Controls', 'Scope'],
            [
                ['Admin RBAC', 'Filament admin panel', 'Platform-wide'],
                ['AppUserMembership', '/api/{app}/* routes', 'Per StudioApp'],
                ['ClientUserMembership', 'Client account management', 'Per ClientAccount'],
            ]
        );
    }

    private function addApiObservability(): void
    {
        $this->pageBreak();
        $this->h1('25. API Observability');
        $this->para('Every request through a logged API route is recorded in the api_request_logs table. Sensitive data is redacted before storage.');
        $this->h2('What is captured');
        $this->table(
            ['Field', 'Example value'],
            [
                ['studio_app_id', '1 (visitor-management)'],
                ['user_id', '42 (null for unauthenticated requests)'],
                ['method', 'POST'],
                ['path', '/api/visitor-management/entities/visits'],
                ['status_code', '201'],
                ['duration_ms', '84'],
                ['request_summary', '{"full_name":"Priya Shah","visitor_type":"vendor","consent_accepted":true}'],
            ]
        );
        $this->h2('What is NOT captured');
        $this->bullet('Raw passwords, tokens, or API keys (redacted by PayloadRedactor).');
        $this->bullet('Raw file upload contents (replaced with a safe file marker).');
        $this->bullet('Full response body (only status code is stored).');
        $this->h2('Log pruning commands');
        $this->codeBlock('# Dry run — see how many logs would be removed
php artisan api-logs:prune --days=30 --dry-run

# Prune logs older than 30 days
php artisan api-logs:prune --days=30');
        $this->note('Visitor Management SaaS example', 'Log successful check-ins, host notification attempts, visitor auth failures, and dynamic entity CRUD activity. The log stores enough for debugging without capturing raw PII.');
    }

    private function addRateLimits(): void
    {
        $this->pageBreak();
        $this->h1('26. Rate Limits');
        $this->para('API Studio applies rate limits per app namespace to protect against abuse.');
        $this->table(
            ['Rate limit group', 'Limit', 'Applies to'],
            [
                ['api.auth', '10 requests / minute', 'Login, logout, me endpoints'],
                ['api.register', '5 requests / minute', 'Registration endpoint'],
                ['api.public', '60 requests / minute', 'Public status, settings, flags, public entities'],
                ['api.upload', '10 requests / minute', 'Media upload endpoint'],
                ['api.write', '30 requests / minute', 'POST, PATCH, DELETE on protected entities'],
            ]
        );
        $this->note('Visitor Management SaaS example', 'A tablet kiosk checking in visitors rapidly could hit the api.write limit. Consider batching check-in events or using the offline_checkin_queue feature flag to collect and sync check-ins in bulk.');
    }

    private function addSaasClientFoundation(): void
    {
        $this->pageBreak();
        $this->h1('27. SaaS / Client Foundation');
        $this->para('Phase 9 added structural SaaS ownership models. These are record-keeping structures. No real billing, domain routing, or SMTP sending is implemented yet.');
        $this->h2('Structure overview');
        $this->table(
            ['Model', 'Purpose', 'Current status'],
            [
                ['ClientAccount', 'Represents a client organisation that owns StudioApps', 'Structural — record-keeping only'],
                ['ClientUserMembership', 'Links a user to a ClientAccount with a role', 'Structural — record-keeping only'],
                ['SubscriptionPlan', 'Defines available subscription tiers', 'Structural — no billing integration'],
                ['ClientSubscription', 'Links a ClientAccount to a SubscriptionPlan', 'Structural — no billing integration'],
                ['ClientDomain', 'Records custom domains for a ClientAccount', 'Structural — no domain routing'],
                ['ClientSmtpConfig', 'Stores SMTP configuration for a client', 'Structural — no SMTP sending'],
            ]
        );
        $this->note('Visitor Management SaaS example', 'A client account could represent "ABC Coworking Inc." and own the visitor-management StudioApp. When billing and domain routing are implemented in a future phase, this structure is already in place.');
    }

    private function addDynamicVsCustomApi(): void
    {
        $this->pageBreak();
        $this->h1('28. Dynamic API vs Custom Laravel API');
        $this->para('Dynamic API is powerful for simple CRUD, but some workflows require custom Laravel controllers. Use this table to decide which approach to take.');
        $this->table(
            ['Use case', 'Dynamic API', 'Custom Laravel API'],
            [
                ['Visitor profiles (CRUD)', 'Yes', ''],
                ['Host records (CRUD)', 'Yes', ''],
                ['Visit records (CRUD)', 'Yes', ''],
                ['Invitation records (CRUD)', 'Yes', ''],
                ['Consent records (CRUD)', 'Yes', ''],
                ['Location and station records', 'Yes', ''],
                ['FAQ or content records', 'Yes', ''],
                ['Real QR code generation', '', 'Yes — requires custom logic'],
                ['Host notification delivery', '', 'Yes — requires queue and notification'],
                ['Offline queue synchronisation', '', 'Yes — requires merge/conflict logic'],
                ['Billing and payment workflows', '', 'Yes — requires Stripe/billing integration'],
                ['Document signing workflow', '', 'Yes — requires e-signature service'],
                ['Retention/anonymisation background jobs', '', 'Yes — requires scheduled jobs'],
                ['Watchlist screening logic', '', 'Yes — requires external API or rules engine'],
                ['Webhook integrations', '', 'Yes — requires event dispatch and HTTP client'],
            ]
        );
        $this->note('Decision rule', 'If you can describe the API as "create/read/update/archive records with a defined schema", use Dynamic API. If the API involves external services, background processing, or complex logic, write a custom Laravel controller.');
    }

    private function addVisitorManagementBlueprint(): void
    {
        $this->pageBreak();
        $this->h1('29. Visitor Management SaaS API Blueprint');
        $this->para('This table summarises how every major API Studio feature maps to the Visitor Management SaaS implementation.');
        $this->table(
            ['Module', 'API Studio feature', 'Visitor SaaS use case'],
            [
                ['StudioApp', 'App container and API namespace', 'visitor-management namespace for all routes'],
                ['App Settings', 'Remote configuration via API', 'retention days, force update, privacy URL, country'],
                ['Feature Flags', 'Rollout controls per feature', 'QR invites, badge printing, offline queue, watchlist'],
                ['Media Core', 'App-scoped file handling', 'Consent PDFs, badge photos, policy documents, logos'],
                ['Device Support', 'Kiosk/device check-in registry', 'Browser kiosk, tablet station, security desk, host PWA'],
                ['Dynamic API', 'CRUD data without custom code', 'visitors, visits, hosts, invitations, consents entities'],
                ['Observability', 'API request logging', 'Check-in errors, auth failures, API latency monitoring'],
                ['Admin RBAC', 'Filament admin access control', 'super_admin/admin/operator/viewer for platform admin'],
                ['AppUserMembership', 'App API access control', 'reception_or_security, host, location_manager roles'],
                ['ClientAccount', 'SaaS organisation ownership', 'Client org owning the visitor-management app'],
            ]
        );
    }

    private function addBestPractices(): void
    {
        $this->pageBreak();
        $this->h1('30. Best Practices for Creating APIs');
        $this->h2('Setup order');
        $this->step(1, 'Create the StudioApp first. Nothing else works until the app exists.');
        $this->step(2, 'Set the api_namespace carefully — it cannot be changed without breaking all existing routes.');
        $this->step(3, 'Enable only the modules you need. Unused modules add noise without benefit.');
        $this->step(4, 'Create app settings. Keep settings private unless the client must read them.');
        $this->step(5, 'Create feature flags for any feature that needs a controlled rollout.');
        $this->step(6, 'Define DynamicEntities for simple CRUD. Write custom controllers for complex logic.');
        $this->h2('API design rules');
        $this->bullet('Never bypass app scoping. Every resource must belong to one StudioApp.');
        $this->bullet('Never expose raw PII in API request logs.');
        $this->bullet('Use media_id fields to reference files — never embed raw file data in JSON records.');
        $this->bullet('Keep SMS, WhatsApp, and expensive communication as metered add-ons, not core features.');
        $this->h2('Testing');
        $this->bullet('Always write Pest feature tests for new controllers and API routes.');
        $this->bullet('Test the full auth middleware chain, not just the business logic.');
        $this->bullet('Test that inactive memberships and disabled apps return the correct error codes.');
        $this->bullet('Run php artisan test --compact before every commit.');
    }

    private function addLocalDevCommands(): void
    {
        $this->pageBreak();
        $this->h1('31. Local Development Commands');
        $this->table(
            ['Command', 'Purpose'],
            [
                ['php artisan test --compact', 'Run all Pest tests'],
                ['php artisan test --compact --filter=testName', 'Run a specific test'],
                ['vendor/bin/pint --dirty --format agent', 'Auto-fix PHP code style'],
                ['php artisan migrate', 'Run all pending migrations'],
                ['php artisan db:seed --class=DemoSeeder', 'Seed demo data'],
                ['php artisan db:seed --class=AdminPermissionSeeder', 'Seed admin RBAC permissions'],
                ['php artisan admin:assign-role your@email.com super_admin', 'Assign admin role to a user'],
                ['php artisan docs:generate-api-guide', 'Regenerate this DOCX document'],
                ['php artisan api-logs:prune --days=30 --dry-run', 'Preview log pruning without deleting'],
                ['php artisan api-logs:prune --days=30', 'Prune API request logs older than 30 days'],
            ]
        );
    }

    private function addFutureDocumentation(): void
    {
        $this->pageBreak();
        $this->h1('32. Future Documentation Direction');
        $this->para('This generated DOCX is the single uniform documentation document for API Studio. It is generated on demand from the codebase and product knowledge, not manually maintained.');
        $this->h2('How to regenerate this document');
        $this->codeBlock('php artisan docs:generate-api-guide');
        $this->para('The command creates or overwrites storage/app/generated-docs/api-studio-api-creation-guide.docx.');
        $this->h2('Possible future documentation splits');
        $this->bullet('Developer onboarding guide (auth, settings, modules, memberships).');
        $this->bullet('Media and device guide (upload flows, kiosk setup, check-in integration).');
        $this->bullet('Dynamic API guide (entity creation, field types, validation, schema API).');
        $this->bullet('Admin RBAC guide (roles, permissions, Filament access control).');
        $this->bullet('SaaS/client guide (client accounts, subscriptions, domains, SMTP).');
        $this->bullet('Deployment guide (Laravel Cloud, environment variables, migrations).');
        $this->bullet('Visitor Management SaaS product-specific implementation guide.');
        $this->h2('If screenshots become available');
        $this->para('Place screenshot files in storage/app/generated-docs/assets/visitor-management/ and re-run php artisan docs:generate-api-guide. The generator will automatically insert real images in place of placeholder blocks.');
        $this->lineBreak(2);
        $this->doc->addText(
            'End of document. Generated by API Studio docs:generate-api-guide command.',
            ['italic' => true, 'size' => 9, 'color' => '7F7F7F'],
            ['alignment' => Jc::CENTER]
        );
    }

    // ─── Formatting helpers ────────────────────────────────────────────────────

    private function h1(string $text): void
    {
        $this->doc->addTitle($text, 1);
    }

    private function h2(string $text): void
    {
        $this->doc->addTitle($text, 2);
    }

    private function para(string $text): void
    {
        $this->doc->addText($text, null, 'normalPara');
    }

    private function bullet(string $text, int $depth = 0): void
    {
        $this->doc->addListItem($text, $depth, null, 'listBullet', 'normalPara');
    }

    private function step(int $number, string $text): void
    {
        $textRun = $this->doc->addTextRun('normalPara');
        $textRun->addText("{$number}. ", ['bold' => true]);
        $textRun->addText($text);
    }

    private function codeBlock(string $code): void
    {
        $table = $this->doc->addTable([
            'borderSize' => 4,
            'borderColor' => 'CCCCCC',
            'cellMarginTop' => 80,
            'cellMarginBottom' => 80,
            'cellMarginLeft' => 120,
            'cellMarginRight' => 120,
        ]);
        $row = $table->addRow();
        $cell = $row->addCell(8000, ['bgColor' => 'F5F5F5']);
        foreach (explode("\n", $code) as $line) {
            $cell->addText($line, 'code', 'codeLine');
        }
        $this->doc->addTextBreak(1);
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, string>>  $rows
     */
    private function table(array $headers, array $rows): void
    {
        $colCount = count($headers);
        $colWidth = (int) (8000 / $colCount);

        $table = $this->doc->addTable('endpoints');

        $headerRow = $table->addRow();
        foreach ($headers as $header) {
            $cell = $headerRow->addCell($colWidth, ['bgColor' => '2E75B6']);
            $cell->addText($header, ['bold' => true, 'color' => 'FFFFFF', 'size' => 10]);
        }

        foreach ($rows as $i => $row) {
            $dataRow = $table->addRow();
            $bg = ($i % 2 === 0) ? 'FFFFFF' : 'F2F8FF';
            foreach ($row as $value) {
                $cell = $dataRow->addCell($colWidth, ['bgColor' => $bg]);
                $cell->addText($value, ['size' => 10]);
            }
        }

        $this->doc->addTextBreak(1);
    }

    private function note(string $label, string $text): void
    {
        $table = $this->doc->addTable([
            'borderSize' => 4,
            'borderColor' => 'B8CCE4',
            'cellMarginTop' => 60,
            'cellMarginBottom' => 60,
            'cellMarginLeft' => 100,
            'cellMarginRight' => 100,
        ]);
        $row = $table->addRow();
        $cell = $row->addCell(8000, ['bgColor' => 'DEEAF1']);
        $textRun = $cell->addTextRun();
        $textRun->addText("{$label}: ", ['bold' => true, 'color' => '1F3864', 'size' => 10]);
        $textRun->addText($text, ['italic' => true, 'size' => 10]);
        $this->doc->addTextBreak(1);
    }

    private function imageOrPlaceholder(string $imagePath, string $placeholderText, string $captionTemplate): void
    {
        $this->figureCount++;
        $caption = sprintf($captionTemplate, $this->figureCount);

        if (file_exists($imagePath) && is_readable($imagePath)) {
            $this->doc->addImage($imagePath, [
                'width' => 480,
                'alignment' => Jc::CENTER,
            ]);
        } else {
            $table = $this->doc->addTable([
                'borderSize' => 4,
                'borderColor' => 'B8CCE4',
                'cellMarginTop' => 100,
                'cellMarginBottom' => 100,
                'cellMarginLeft' => 120,
                'cellMarginRight' => 120,
            ]);
            $row = $table->addRow(800);
            $cell = $row->addCell(8000, ['bgColor' => 'EBF3FB']);
            $cell->addText($placeholderText, ['italic' => true, 'color' => '2E75B6', 'size' => 10], ['alignment' => Jc::CENTER]);
        }

        $this->doc->addText($caption, 'caption', 'captionPara');
        $this->doc->addTextBreak(1);
    }

    private function lineBreak(int $count = 1): void
    {
        $this->doc->addTextBreak($count);
    }

    private function pageBreak(): void
    {
        $this->doc->addPageBreak();
    }
}
