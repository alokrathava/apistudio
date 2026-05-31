# Admin RBAC & Operational Maintenance

## Admin Roles

API Studio uses Spatie Laravel Permission to manage who can access the Filament admin panel and what they can do.

| Role | Description |
|------|-------------|
| `super_admin` | Full access — bypasses all policy checks via `Gate::before` |
| `admin` | Broad access to most resources; can view/create/update/delete but cannot force-delete |
| `operator` | Operational access; can manage media, devices, and dynamic data; view-only on platform config |
| `viewer` | Read-only access to all admin resources |

**Important:** These are admin panel roles, completely separate from `AppUserMembership` roles (which govern API client access). App membership roles do not grant Filament panel access.

## Permission Naming Convention

Permissions follow the format `{action}:{resource}`.

**Actions:** `view_any`, `view`, `create`, `update`, `delete`, `restore`, `force_delete`

**Resources:** `studio_app`, `app_module`, `app_key`, `user`, `app_user_membership`, `app_setting`, `feature_flag`, `api_request_log`, `media_collection`, `media_item`, `device_type`, `device`, `device_check_in`, `dynamic_entity`, `dynamic_field`, `dynamic_record`

Examples: `view_any:studio_app`, `create:media_item`, `delete:dynamic_record`

## Read-Only Resources

The following resources are immutable in the admin UI regardless of role (super_admin bypasses this via Gate::before, but the Filament resource has no create/edit pages):

- `api_request_log` — logs are written by the system only
- `device_check_in` — check-ins are recorded by device API calls only

## Running the Permission Seeder

Run once after initial deployment (or any time roles/permissions are added):

```bash
php artisan db:seed --class=AdminPermissionSeeder
```

The seeder is idempotent — safe to run multiple times. It uses `firstOrCreate` and `syncPermissions`.

## Filament Panel Access

The `User` model implements `FilamentUser`. Only users with an admin role can log in:

```php
public function canAccessPanel(Panel $panel): bool
{
    return $this->hasAnyRole(['super_admin', 'admin', 'operator', 'viewer']);
}
```

In local development (`APP_ENV=local`), Filament allows all users by default. The `canAccessPanel` check is enforced in production.

## Assigning the `super_admin` Role

### Option 1 — Artisan command (recommended)

```bash
php artisan admin:assign-role your-email@example.com super_admin
```

Other roles:
```bash
php artisan admin:assign-role user@example.com admin
php artisan admin:assign-role user@example.com operator
php artisan admin:assign-role user@example.com viewer
```

### Option 2 — Tinker

```bash
php artisan tinker
$user = \App\Models\User::where('email', 'your-email@example.com')->first();
$user->assignRole('super_admin');
```

**Do not lock yourself out.** Always ensure at least one `super_admin` user exists before modifying roles.

## API Request Log Pruning

Prune old logs with the built-in Artisan command:

```bash
# Preview what would be deleted (safe)
php artisan api-logs:prune --days=30 --dry-run

# Delete logs older than 30 days
php artisan api-logs:prune --days=30

# Custom retention period
php artisan api-logs:prune --days=90
```

### Scheduled Pruning

Daily pruning is registered in `routes/console.php`:

```php
Schedule::command('api-logs:prune --days=30')->daily();
```

To activate the scheduler, add to your server crontab:

```cron
* * * * * cd /path/to/apistudio && php artisan schedule:run >> /dev/null 2>&1
```

No queue, Redis, or Horizon required.

## Policy Summary

| Resource | admin | operator | viewer | Notes |
|----------|-------|----------|--------|-------|
| `studio_app` | CRUD | view only | view only | |
| `app_module` | CRUD | view only | view only | |
| `app_key` | view only | view only | view only | delete/force_delete always denied |
| `user` | CRUD* | view only | view only | *cannot delete self |
| `app_user_membership` | CRUD | view only | view only | |
| `app_setting` | CRUD | view only | view only | |
| `feature_flag` | CRUD | view only | view only | |
| `api_request_log` | view only | view only | view only | immutable |
| `media_collection` | CRUD | CRUD | view only | |
| `media_item` | CRUD | CRUD | view only | |
| `device_type` | CRUD | CRUD | view only | |
| `device` | CRUD | CRUD | view only | |
| `device_check_in` | view only | view only | view only | immutable |
| `dynamic_entity` | CRUD | CRUD | view only | |
| `dynamic_field` | CRUD | CRUD | view only | |
| `dynamic_record` | CRUD | CRUD | view only | |

`force_delete` is restricted to `super_admin` only.
