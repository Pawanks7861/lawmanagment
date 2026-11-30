# Advocate Suite

Premium Legal Practice Management System for Indian advocates, chambers, and law firms.

## Single URL (live & local)

Everything runs on **one** Laravel URL — no separate frontend host.

| Environment | Open |
|-------------|------|
| Local | http://127.0.0.1:8010/login |
| Live | https://priya.buildify360.com/login |

## Stack

Laravel 12 + Inertia + Vue 3 + Vite (same pattern as tiwanaerp).

## Local run

```powershell
$env:PATH = "C:\wamp64\bin\php\php8.3.6;C:\composer;C:\Program Files\nodejs;" + $env:PATH

# .env: APP_URL and FRONTEND_URL both http://localhost:8010
php artisan migrate --seed
npm install
npm run build   # or npm run dev
C:\wamp64\bin\php\php8.3.6\php.exe artisan serve --host=127.0.0.1 --port=8010
```

| Email | Password |
|-------|----------|
| `admin@advocatesuite.local` | `Password@123` |

## Live (cPanel)

1. Document root → `public/`
2. `.env`: `APP_URL` and `FRONTEND_URL` both `https://priya.buildify360.com`
3. `composer install --no-dev && npm ci && npm run build`
4. `php artisan migrate --force && php artisan db:seed --class=ProductionSeeder --force`
5. `php artisan optimize:clear`

No `app.` subdomain. No Node app required at runtime.

## Docs

- [Architecture](docs/ARCHITECTURE.md)
- [Deployment](docs/DEPLOYMENT.md)
