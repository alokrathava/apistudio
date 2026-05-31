# Phase 9 — SaaS / Client Platform Foundation

## Overview

Phase 9 introduces the ownership-based SaaS foundation to API Studio. Client organizations (`ClientAccount`) can own `StudioApp` instances, manage user memberships, hold subscription records, and register domain and SMTP configuration records. No billing, tenancy package, real domain routing, or real SMTP sending is implemented in this phase — only the structural foundation.

---

## ClientAccount

Represents a client organization or tenant owner. Each `ClientAccount`:

- Has a UUID (auto-generated, unique)
- Has a unique slug
- Tracks status (`active`, `trial`, `suspended`, `archived`)
- Stores contact, billing, and support email metadata
- Soft-deletes
- Owns many `StudioApp`, `ClientUserMembership`, `ClientSubscription`, `ClientDomain`, `ClientSmtpConfig`

**Status helpers:** `isActive()`, `isTrial()`, `isSuspended()`, `isArchived()`

---

## ClientUserMembership vs AppUserMembership

These are **separate** and serve different purposes:

| | ClientUserMembership | AppUserMembership |
|---|---|---|
| Scope | Client/organization account | Specific StudioApp |
| Purpose | Organizational access | App API access |
| Does not grant | App API access | Client account access |

A user with a `ClientUserMembership` role of `owner` does **not** automatically gain API access to any `StudioApp`. `AppUserMembership` is still required for app-level API access.

**ClientUserRole values:** `owner`, `admin`, `developer`, `billing`, `viewer`

**Status helpers:** `isActive()`, `isInvited()`, `isSuspended()`, `isRemoved()`

---

## Client-Owned StudioApps

`StudioApp` now has a nullable `client_account_id` foreign key:

- Existing `StudioApp` records without a client owner continue to work unchanged
- `client_account_id` is set to `NULL` on `ClientAccount` delete (nullOnDelete)
- App-scoped API behavior is not affected by the presence or absence of `client_account_id`

---

## SubscriptionPlan

A configurable plan record with:

- Unique `key` identifier
- `price_cents` (no Stripe/Cashier integration yet)
- `currency` (default `CAD`)
- `billing_interval` (`monthly`, `yearly`, `one_time`, `custom`, or null)
- `limits` and `features` as JSON arrays
- `is_public` flag for future public plan listings
- Soft-deletes

**Status:** `active`, `inactive`, `archived`

**Helpers:** `isActive()`, `isPublic()`

---

## ClientSubscription

Links a `ClientAccount` to a `SubscriptionPlan` (nullable). Tracks subscription lifecycle dates:

- `starts_at`, `trial_ends_at`
- `current_period_starts_at`, `current_period_ends_at`
- `ends_at`, `cancelled_at`

**Status values:** `trialing`, `active`, `past_due`, `cancelled`, `expired`

**Helpers:** `isTrialing()`, `isActive()`, `isCancelled()`, `isExpired()`

No payment processing or Stripe integration is implemented.

---

## ClientDomain

Record-keeping for custom domains a client wants to associate:

- Unique `domain` field
- `verification_token` for future DNS verification (not automated yet)
- `verified_at`, `primary_at` timestamps

**Status values:** `pending`, `verified`, `failed`, `disabled`

**Helpers:** `isPending()`, `isVerified()`, `isPrimary()`

No real custom-domain routing is implemented.

---

## ClientSmtpConfig

Stores SMTP configuration for a client:

- `host`, `port`, `encryption`, `username`
- `from_name`, `from_email`, `reply_to_email`
- `password_encrypted` is **never** included in serialized output (`$hidden`)
- `password_encrypted` is **not** in `$fillable` and cannot be set via mass assignment
- `maskPassword()` returns `••••••••` for display purposes

**Status values:** `active`, `inactive`, `failed`

No real email sending is implemented.

---

## Filament Admin UI

All Phase 9 resources are available under the **SaaS / Clients** navigation group:

- **Client Accounts** — full CRUD with relation managers for apps, memberships, subscriptions, domains, SMTP configs
- **Client User Memberships** — manage user → client account associations
- **Subscription Plans** — manage plan catalog
- **Client Subscriptions** — manage per-client subscription records
- **Client Domains** — manage domain records
- **Client SMTP Configs** — manage SMTP records (password field excluded from display)

---

## RBAC / Permissions

Phase 9 adds permissions for six new resources using the existing Spatie permission system:

| Resource | super_admin | admin | operator | viewer |
|---|---|---|---|---|
| client_account | all | CRUD+restore | view only | view only |
| client_user_membership | all | CRUD+restore | view only | view only |
| subscription_plan | all | CRUD+restore | view only | view only |
| client_subscription | all | CRUD+restore | view only | view only |
| client_domain | all | CRUD+restore | view only | view only |
| client_smtp_config | all | CRUD+restore | view only | view only |

`super_admin` bypasses all checks via `Gate::before`. `admin` can do everything except `force_delete`.

Seeder is idempotent — safe to run multiple times.

---

## Security Boundaries

- App-scoped APIs continue to work regardless of `client_account_id` value on `StudioApp`
- `ClientUserMembership` does **not** grant `AppUserMembership` access
- `password_encrypted` is never serialized, never displayed, never logged
- No billing actions — no charges can be made
- No real domain routing — no DNS resolution occurs
- No real SMTP sending — no emails are dispatched

---

## What Is Not Implemented Yet

The following are intentionally deferred to future phases:

- **Stripe/Cashier billing** — no payment processing, invoices, or webhooks
- **Real subscription enforcement** — no plan limit checking at API level
- **Tenancy package** — no separate tenant databases or full isolation
- **Real custom-domain routing** — no DNS verification automation or routing
- **Real SMTP sending** — no email dispatch via client config
- **Developer portal** — no Docusaurus or external docs site
- **Plugin marketplace** — not in scope
- **No-code workflow engine** — not in scope

---

## Future Phase Notes (Phase 11+)

When billing is added:
- Install Laravel Cashier and wire `ClientAccount` or a billing model to Stripe/Paddle
- Add `stripe_customer_id` and `stripe_subscription_id` to relevant models
- Implement subscription enforcement middleware for API routes
- Add invoice model and webhook handling

When custom domains are added:
- Implement DNS TXT record verification using the existing `verification_token`
- Add wildcard or per-domain routing middleware
- Wire to a DNS provider API (Cloudflare, Route53, etc.)

When SMTP is activated:
- Use `password_encrypted` with proper encryption (Laravel's `encrypt()`/`decrypt()`)
- Add SMTP test-send action in Filament
- Wire per-client mailer config in mail service
