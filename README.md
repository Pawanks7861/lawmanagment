# Advocate Suite

Premium Legal Practice Management System for Indian advocates, chambers, and law firms.

**Practice • Manage • Grow**

## Stack

| Layer | Technology |
|-------|------------|
| Full UI (primary) | **Next.js 15** SPA in `frontend/` (Sanctum cookie auth → `/api/v1`) |
| API / domain | Laravel 12 (PHP 8.2+), MySQL 8+, Spatie Permission |
| Lightweight UI | Inertia.js + Vue 3 on the Laravel origin (fallback / cPanel shell) |

## Repository layout

```
lawmanagment/
  app/            Domain, HTTP, services
  frontend/       Full Next.js product UI (use this after login)
  resources/js/   Inertia Vue pages (lightweight shell)
  public/         Laravel web root
  routes/         web.php + api.php (/api/v1)
  docs/           Architecture, API, deployment
```

## Local development (WAMP) — full product

Run **both** servers. The full UI is on port **3000**.

```powershell
$env:PATH = "C:\wamp64\bin\php\php8.3.6;C:\wamp64\bin\mysql\mysql8.3.0\bin;C:\composer;C:\Program Files\nodejs;" + $env:PATH

# API (once)
copy .env.example .env   # if needed
# Ensure:
#   APP_URL=http://localhost:8000
#   FRONTEND_URL=http://localhost:3000
#   SANCTUM_STATEFUL_DOMAINS=localhost:3000,127.0.0.1:3000,localhost:8000,127.0.0.1:8000
php artisan key:generate
php artisan migrate:fresh --seed
C:\wamp64\bin\php\php8.3.6\php.exe artisan serve --port=8000

# Full UI (second terminal)
cd frontend
copy .env.example .env.local
npm install
npm run dev
```

Open **http://localhost:3000/login** and sign in with the seeded Super Admin.

| Email | Password | Role |
|-------|----------|------|
| `admin@advocatesuite.local` | `Password@123` | Platform Super Admin + chamber owner |

- `http://localhost:8000` redirects to the SPA when `FRONTEND_URL` differs from `APP_URL`
- `http://localhost:8000/login` remains the lightweight Inertia shell (optional)

## Documentation

- [Architecture](docs/ARCHITECTURE.md)
- [Deployment](docs/DEPLOYMENT.md)
- [Implementation status](docs/IMPLEMENTATION_STATUS.md)

## Production notes

- **Full UI:** host the Next.js app (`frontend/`) with `NEXT_PUBLIC_API_URL` pointing at your Laravel API, and set Laravel `FRONTEND_URL` + `SANCTUM_STATEFUL_DOMAINS` to that SPA origin.
- **cPanel API-only / shell:** point the domain document root at Laravel `public/`, build Inertia assets with root `npm run build`, and either set `FRONTEND_URL` to the SPA host or keep it equal to `APP_URL` for the lightweight UI only.
