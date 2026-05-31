# API Studio — Document Generator

## Overview

The document generator produces a single professional DOCX file that explains how to create, manage, and consume APIs in API Studio. It uses the PHPWord library (`phpoffice/phpword`) and requires no frontend build tools, Docusaurus, or Vite.

## Output

| Item | Path |
|---|---|
| Generated DOCX | `storage/app/generated-docs/api-studio-api-creation-guide.docx` |
| Assets directory | `storage/app/generated-docs/assets/visitor-management/` |

## Command

```bash
php artisan docs:generate-api-guide
```

The command:
1. Creates `storage/app/generated-docs/` if it does not exist.
2. Creates `storage/app/generated-docs/assets/visitor-management/` if it does not exist.
3. Generates `api-studio-api-creation-guide.docx` (overwrites any previous file).
4. Prints the output path and file size.

## Source files

| File | Purpose |
|---|---|
| `app/Services/Documentation/ApiStudioApiGuideGenerator.php` | Generator service — all sections and formatting |
| `app/Console/Commands/GenerateApiStudioApiGuide.php` | Artisan command that calls the generator |
| `tests/Feature/GenerateApiStudioApiGuideTest.php` | Pest tests for command exit code, file existence, ZIP magic bytes, and image insertion |

## Adding real screenshots

Place PNG or JPEG files in `storage/app/generated-docs/assets/visitor-management/` before running the command. The generator will insert real images in place of placeholder blocks for the following filenames:

| Filename | Used in section |
|---|---|
| `product-positioning.png` | Section 3 — Visitor Management SaaS Overview |
| `studio-app-create.png` | Section 5 — Creating a StudioApp |
| `middleware-flow.png` | Section 11 — Middleware Flow |
| `dynamic-entity-create.png` | Section 17 — Dynamic API |
| `dynamic-field-setup.png` | Section 17 — Dynamic API |
| `visitor-checkin-flow.png` | Section 18 — Worked Example |
| `privacy-compliance.png` | Section 23 — Privacy and Compliance |

If a file does not exist, a styled placeholder block is inserted instead. Re-run the command after adding images.

## Document sections

1. Title Page
2. Table of Contents
3. How to Read This Document
4. API Studio Overview
5. Visitor Management SaaS — Worked Example Overview
6. Core API Concept — StudioApp as API Container
7. Creating a StudioApp
8. Enabling Modules
9. Creating Settings and Feature Flags
10. Creating Users and App Memberships
11. Authentication Flow
12. Standard API Response Format
13. Middleware Flow
14. API Route Structure
15. App Settings API
16. Feature Flags API
17. Media API
18. Device API
19. Dynamic API / Headless CMS
20. Worked Example — Creating Visitor Management APIs
21. Example Schema Response
22. Example Validation Error
23. Update and Archive Flow
24. Security Rules
25. Privacy and Compliance Mapping
26. Admin RBAC vs App Membership vs Client Membership
27. API Observability
28. Rate Limits
29. SaaS / Client Foundation
30. Dynamic API vs Custom Laravel API
31. Visitor Management SaaS API Blueprint
32. Best Practices for Creating APIs
33. Local Development Commands
34. Future Documentation Direction

## Worked example

The document uses the **Web-First Visitor Management SaaS for SMBs in India and Canada** PDF as a practical example throughout every section. Key areas covered:

- QR pre-registration, host notifications, visitor logs, configurable retention
- Consent capture, RBAC, media handling, device/check-in support
- Privacy-forward architecture and compliance mapping
- Complete DynamicEntity schema for visitors, visits, hosts, invitations, and consents
- Visitor Management SaaS API Blueprint table mapping every API Studio feature to a real use case

## Testing

```bash
php artisan test --compact --filter=GenerateApiStudioApiGuide
```

Tests verify:
- Command exits with code 0
- DOCX file is created at the correct path
- File size is greater than 0
- File starts with `PK` ZIP magic bytes (valid DOCX)
- Assets directory is created
- Missing images are handled gracefully with placeholders
- Real images are inserted when present in the assets folder
