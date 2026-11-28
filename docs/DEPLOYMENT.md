# Deployment Guide — Advocate Suite

Phase 7 templates: `docs/PRODUCTION_ARCHITECTURE.md`, `deploy/`.

Production env samples: `.env.production.example`.

Pre-deploy: `php artisan production:check-config --strict`

## 0. Live full UI on cPanel (Option B)

Same developed Next UI on a subdomain + Laravel API on the apex:

→ **[CPANEL_OPTION_B.md](CPANEL_OPTION_B.md)**  
→ Login: `https://app.priya.buildify360.com/login`

## 1. Local development

See root `README.md`. Summary:

- PHP 8.2+ (prefer 8.3), Composer, MySQL 8, Node 20+
- Laravel API: `php artisan serve --port=8010`
- Full UI: `cd frontend && npm run dev` → `http://localhost:3000/login`
- Queue (optional): `php artisan queue:work`
- Scheduler (optional): `php artisan schedule:work`

## 2. Environment variables

```env
APP_NAME="Advocate Suite"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://priya.buildify360.com
FRONTEND_URL=https://priya.buildify360.com

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=advocate_suite
DB_USERNAME=advocate_app
DB_PASSWORD=strong-secret
DB_COLLATION=utf8mb4_unicode_ci

SESSION_DRIVER=database
SESSION_DOMAIN=
SESSION_SECURE_COOKIE=true
SANCTUM_STATEFUL_DOMAINS=priya.buildify360.com

QUEUE_CONNECTION=database
FILESYSTEM_DISK=local
SEED_DEMO=false
```

`FRONTEND_URL` must equal `APP_URL` for the single-host Inertia app.

## 3. cPanel / shared hosting

1. Upload the repo (without `node_modules` / `vendor` if you install on server).
2. Set the domain **document root** to `.../public`.
3. PHP 8.2+ with required extensions.
4. `composer install --no-dev -o`
5. Copy `.env`, set `DB_*`, `DB_COLLATION=utf8mb4_unicode_ci`, and seed login vars.
6. `php artisan key:generate` (only on first deploy)
7. `php artisan migrate --force`
8. `php artisan db:seed --class=ProductionSeeder --force`
9. `npm ci && npm run build`
10. Permissions: `storage/` and `bootstrap/cache/` writable.
11. Cron + queue worker if available.
12. Force HTTPS. Change seed password after first login.

## 4. Linux VPS

Same as cPanel: document root `public/`, Composer, migrate, seed, `npm run build`.
