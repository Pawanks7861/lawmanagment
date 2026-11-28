# Deployment Guide — Advocate Suite

Phase 7 templates: `docs/PRODUCTION_ARCHITECTURE.md`, `deploy/`.

Production env samples: `.env.production.example`.

Pre-deploy: `php artisan production:check-config --strict`

## 1. Local development

See root `README.md`. Summary:

- PHP 8.2+ (prefer 8.3), Composer, MySQL 8, Node 20+
- `php artisan migrate --seed`
- `npm install && npm run build` (or `npm run dev`)
- `php artisan serve` on `:8000`
- Queue (optional): `php artisan queue:work`
- Scheduler (optional): `php artisan schedule:work`

## 2. Environment variables

```env
APP_NAME="Advocate Suite"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://priya.buildify360.com
APP_TIMEZONE=Asia/Kolkata
FRONTEND_URL=https://priya.buildify360.com

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=advocate_suite
DB_USERNAME=advocate_app
DB_PASSWORD=strong-secret

SESSION_DRIVER=database
SESSION_DOMAIN=
SESSION_SECURE_COOKIE=true
SANCTUM_STATEFUL_DOMAINS=priya.buildify360.com

QUEUE_CONNECTION=database
FILESYSTEM_DISK=local
SEED_DEMO=false
```

For a single-host Inertia app, leave `SESSION_DOMAIN` empty (host-only cookies) or set it to your apex if you use subdomains for the API only.

## 3. cPanel / shared hosting

1. Upload the repo (without `node_modules` / `vendor` if you install on server).
2. Set the domain **document root** to `.../public`.
3. PHP 8.2+ with required extensions.
4. `composer install --no-dev -o`
5. Copy `.env`, `php artisan key:generate`, migrate, `php artisan db:seed --class=ProductionSeeder`
6. Create admin: `php artisan platform:bootstrap-admin` then `php artisan platform:provision-chamber --activate` (or local owner seeder only outside production).
7. `npm ci && npm run build` (on a machine with Node, then upload `public/build` if the host has no Node).
8. Permissions: `storage/` and `bootstrap/cache/` writable.
9. Cron: `* * * * * php /path/to/artisan schedule:run`
10. Queue worker if available.
11. Force HTTPS (AutoSSL).

## 4. Linux VPS

1. Point Nginx/Apache document root to `public/`.
2. Same Composer / migrate / seed / asset build steps as above.
3. Supervisor/systemd for `queue:work` — see `deploy/`.
4. TLS via Let's Encrypt.

## 5. File storage

- Private documents: `storage/app/private/`
- Never expose private disk as a public URL without authorization

## 6. Go-live hygiene

- `APP_DEBUG=false`
- Strong DB password and restricted DB user
- No `SEED_DEMO=true` in production
- Do not claim email/court/AI live capability without host proof
