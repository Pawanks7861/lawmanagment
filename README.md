# Advocate Suite

Premium Legal Practice Management System for Indian advocates, chambers, and law firms.

**Practice • Manage • Grow**

## Stack (tiwanaerp-style)

| Layer | Technology |
|-------|------------|
| App | Laravel 12 + **Inertia.js + Vue 3 + Vite** (single origin) |
| Auth | Laravel session (web) |
| API | Optional `/api/v1` for integrations |
| Data | MySQL 8+, Spatie Permission |

There is **no `frontend/` Next.js app** and no UI on a second port.

## Local development (WAMP)

```powershell
$env:PATH = "C:\wamp64\bin\php\php8.3.6;C:\wamp64\bin\mysql\mysql8.3.0\bin;C:\composer;C:\Program Files\nodejs;" + $env:PATH

copy .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
npm install
npm run build            # or: npm run dev
php artisan serve --port=8010
```

Open **http://127.0.0.1:8010/login** (use a free port if 8000 is taken).

| Email | Password | Role |
|-------|----------|------|
| `admin@advocatesuite.local` | `Password@123` | Super Admin + chamber owner |

## Production / cPanel

1. Document root → `public/`
2. `composer install --no-dev`
3. `npm ci && npm run build`
4. `php artisan migrate --force`
5. `php artisan db:seed --class=ProductionSeeder --force`
6. Set `APP_ENV=production`, `APP_DEBUG=false`, `FRONTEND_URL` equal to `APP_URL`

## Documentation

- [Architecture](docs/ARCHITECTURE.md)
- [Deployment](docs/DEPLOYMENT.md)
