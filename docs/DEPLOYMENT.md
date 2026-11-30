# Deployment Guide — Advocate Suite

Production env sample: `.env.production.example`.

Pre-deploy: `php artisan production:check-config --strict`

## Single URL (required)

Live product = **one** domain:

`https://priya.buildify360.com/login`

`APP_URL` and `FRONTEND_URL` must be the **same**. No `app.` subdomain. No Node UI process.

## 1. Local development

```powershell
# .env: APP_URL=http://localhost:8010 and FRONTEND_URL=http://localhost:8010
npm install && npm run build
C:\wamp64\bin\php\php8.3.6\php.exe artisan serve --host=127.0.0.1 --port=8010
```

Open http://127.0.0.1:8010/login

## 2. Production env

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://priya.buildify360.com
FRONTEND_URL=https://priya.buildify360.com
SANCTUM_STATEFUL_DOMAINS=priya.buildify360.com
SESSION_DOMAIN=
SESSION_SECURE_COOKIE=true
DB_COLLATION=utf8mb4_unicode_ci
SEED_DEMO=false
```

## 3. cPanel

1. Document root → `.../public`
2. `composer install --no-dev -o`
3. Copy `.env` (single URL values above)
4. `php artisan migrate --force`
5. `php artisan db:seed --class=ProductionSeeder --force`
6. `npm ci && npm run build`
7. `php artisan optimize:clear` (or `config:cache` + `route:cache` + `view:cache`)
8. Cron: `* * * * * php /path/to/artisan schedule:run`

## Note on `resources/frontend/`

Developed Next.js product UI. Deploy with Node on the `app.` subdomain (Option B). See `docs/CPANEL_OPTION_B.md`.
