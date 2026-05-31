# API Studio — Production Readiness Checklist

Use this checklist before deploying API Studio to a production environment.

---

## Environment & Configuration

- [ ] `APP_ENV=production` is set
- [ ] `APP_DEBUG=false` is set (never expose stack traces in production)
- [ ] `APP_KEY` is set to a unique 32-character key (`php artisan key:generate`)
- [ ] `APP_URL` is set to the correct HTTPS URL
- [ ] `.env` file is NOT committed to version control
- [ ] `.env.example` is kept up to date with all required keys

---

## Database

- [ ] `DB_CONNECTION`, `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` are configured
- [ ] Database user has minimal required permissions (not root)
- [ ] `php artisan migrate --force` has been run in production
- [ ] Automated database backups are configured and tested
- [ ] Database connection pool settings are appropriate for expected load

---

## Filesystem / Storage

- [ ] `FILESYSTEM_DISK` is configured for production (e.g. `s3` for AWS, not `public`)
- [ ] If using S3: `AWS_*` environment variables are set
- [ ] `php artisan storage:link` has been run (if using `public` disk)
- [ ] Media file upload limits (`MAX_FILE_SIZE_KB`) are appropriate for your server config
- [ ] `upload_max_filesize` and `post_max_size` in PHP config match or exceed file upload limits
- [ ] Storage bucket permissions are correct (private by default, public URL only for public items)

---

## Queue & Jobs

- [ ] `QUEUE_CONNECTION` is set to a real driver (e.g. `redis`, `database`, not `sync`)
- [ ] Queue workers are running via a process supervisor (e.g. Supervisor, Horizon)
- [ ] Queue workers restart on deploy
- [ ] Dead-letter/failed job handling is configured

---

## Cache

- [ ] `CACHE_STORE` is set to a shared cache (e.g. `redis`, not `file` in multi-server setups)
- [ ] `REDIS_URL` or `REDIS_HOST/PORT/PASSWORD` are configured if using Redis

---

## Session

- [ ] `SESSION_DRIVER` is appropriate (e.g. `redis` or `database` for multi-server)
- [ ] `SESSION_SECURE_COOKIE=true` for HTTPS deployments
- [ ] `SESSION_DOMAIN` matches your deployment domain

---

## Sanctum / Token Security

- [ ] `SANCTUM_STATEFUL_DOMAINS` includes only trusted front-end domains
- [ ] Token expiry is reviewed in `config/sanctum.php` (`expiration` key)
- [ ] Tokens are not stored in local storage on client apps (use secure httponly cookies or memory)
- [ ] Raw app keys are shown only once at creation and are not logged or stored in plaintext
- [ ] `key_hash` column in `app_keys` is never returned by any API endpoint

---

## Rate Limiting

- [ ] Rate limits have been tested with realistic traffic
- [ ] `api.auth` limit (10/min): appropriate for login brute-force protection
- [ ] `api.register` limit (5/min): appropriate to prevent account farming
- [ ] `api.upload` limit (10/min): appropriate for file upload abuse prevention
- [ ] `REDIS_URL` is configured if using Redis-backed rate limiting for accuracy across servers

---

## HTTPS

- [ ] TLS/SSL certificate is installed and valid
- [ ] HTTP redirects to HTTPS
- [ ] HSTS header is configured
- [ ] `APP_URL` uses `https://`

---

## Logging

- [ ] `LOG_CHANNEL` is set to a production-safe channel (e.g. `stack`, `syslog`, or external)
- [ ] Log retention policy is set (rotate/archive old logs)
- [ ] Sensitive data is NOT logged (passwords, tokens, secrets)
- [ ] Error reporting is wired to an alerting service (e.g. Sentry, Bugsnag)

---

## API Request Logs

- [ ] `api_request_logs` table retention policy is defined (consider periodic pruning)
- [ ] Sensitive headers/payloads are not logged (PayloadRedactor is in place)
- [ ] Log volume is monitored — high-frequency API paths may generate large volumes

---

## Telescope

- [ ] Telescope is disabled in production (`TELESCOPE_ENABLED=false`) OR restricted to admin users only
- [ ] `TelescopeServiceProvider` checks environment before registering
- [ ] Telescope data is regularly pruned (`php artisan telescope:prune`)
- [ ] **Never expose Telescope to the public internet**

---

## Filament Admin

- [ ] Admin panel is behind HTTPS
- [ ] Filament auth uses a strong password for all admin users
- [ ] Admin path is not changed (default `/admin`) — consider restricting by IP or VPN if needed
- [ ] Admin-only operations (key management, settings, members) are protected by Filament auth
- [ ] No admin user has password `password` in production

---

## Media Storage

- [ ] Media files are stored on a durable storage backend (S3 or equivalent)
- [ ] Archived media is not deleted immediately — implement a retention/cleanup policy
- [ ] Media item `visibility` is reviewed before going live
- [ ] Public media URLs are cacheable and served via CDN where appropriate

---

## Security Headers

- [ ] `X-Content-Type-Options: nosniff` header is set
- [ ] `X-Frame-Options: DENY` or `SAMEORIGIN` header is set
- [ ] `Content-Security-Policy` header is configured
- [ ] CORS is configured correctly in `config/cors.php`

---

## Composer & Dependencies

- [ ] `composer install --optimize-autoloader --no-dev` was run for the production build
- [ ] `php artisan config:cache` has been run
- [ ] `php artisan route:cache` has been run
- [ ] `php artisan view:cache` has been run
- [ ] Dependencies are up to date and have no known critical vulnerabilities (`composer audit`)

---

## Deployment Smoke Test

After deploying, verify:

- [ ] `GET /up` returns HTTP 200
- [ ] `GET /api/{app}/status` returns the expected app status JSON
- [ ] Login endpoint returns a token
- [ ] Authenticated `/auth/me` request succeeds
- [ ] Media upload works (if storage is configured)
- [ ] A dynamic entity read returns expected data
- [ ] Filament admin loads at `/admin`
- [ ] Rate limiting is active (trigger a login spam to confirm 429 response)

---

## Future Considerations

- **Queue / Redis / Horizon**: As API volume grows, move from `database` queue to Redis + Horizon
- **Read replicas**: Consider a read replica for API request log queries
- **Telescope retention**: Automate `php artisan telescope:prune` via scheduled command
- **API log retention**: Add a scheduled command to prune old `api_request_logs` entries
- **Media CDN**: Add CDN in front of public media storage for performance
- **RBAC**: Integrate Spatie permissions more deeply into Filament resources for multi-admin setups
