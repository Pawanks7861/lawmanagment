# Deployment Guide — Advocate Suite

Phase 7 templates: `docs/PRODUCTION_ARCHITECTURE.md`, `deploy/`.

Production env samples: `.env.production.example`.

Pre-deploy: `php artisan production:check-config --strict`

## 1. Local development

See root `README.md`. Summary for the **full product**:

- PHP 8.2+ (prefer 8.3), Composer, MySQL 8, Node 20+
- `php artisan migrate --seed`
- Laravel API: `php artisan serve` on `:8000`
- Full UI: `cd frontend && npm install && npm run dev` on `:3000`
- Open **http://localhost:3000/login** (not only `:8000`)
- Set `FRONTEND_URL=http://localhost:3000` and include `:3000` in `SANCTUM_STATEFUL_DOMAINS`
- Queue (optional): `php artisan queue:work`
- Scheduler (optional): `php artisan schedule:work`

## 2. Environment variables

```env
APP_NAME="Advocate Suite"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://priya.buildify360.com
APP_TIMEZONE=Asia/Kolkata
# Same-origin shell only (Inertia): set FRONTEND_URL = APP_URL
# Full SPA on another host/subdomain: point FRONTEND_URL at the Next origin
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

For a single-host Inertia shell, leave `SESSION_DOMAIN` empty and set `FRONTEND_URL` equal to `APP_URL`. For the full Next SPA, host `frontend/` separately and list that origin in `SANCTUM_STATEFUL_DOMAINS` + CORS `FRONTEND_URL`.

## 3. cPanel / shared hosting

1. Upload the repo (without `node_modules` / `vendor` if you install on server).
2. Set the domain **document root** to `.../public`.
3. PHP 8.2+ with required extensions.
4. `composer install --no-dev -o`
5. Copy `.env`, set `DB_*`, `DB_COLLATION=utf8mb4_unicode_ci`, and seed login vars (`SEED_OWNER_EMAIL` / `SEED_OWNER_PASSWORD`).
6. `php artisan key:generate`
7. `php artisan migrate --force`
8. `php artisan db:seed --class=ProductionSeeder --force`  
   Creates roles + a chamber owner you can log in with immediately (defaults: `admin@advocatesuite.local` / `Password@123` unless overridden in `.env`).
9. `npm ci && npm run build` (or upload `public/build`).
10. Permissions: `storage/` and `bootstrap/cache/` writable.
11. Cron: `* * * * * php /path/to/artisan schedule:run`
12. Queue worker if available.
13. Force HTTPS (AutoSSL).
14. Change `SEED_OWNER_PASSWORD` after first login.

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
