# Advocate Suite

Premium Legal Practice Management System for Indian advocates, chambers, and law firms.

**Practice • Manage • Grow**

## Stack

| Layer | Technology |
|-------|------------|
| App | Laravel 12 (PHP 8.2+), Inertia.js, Vue 3, Vite, Tailwind CSS 4 |
| Auth | Same-origin Laravel session (web) + optional Sanctum for `/api/v1` |
| Data | MySQL 8+, Spatie Permission, private file storage |

## Repository layout

```
lawmanagment/
  app/           Domain, HTTP, services
  resources/js/  Inertia Vue pages (Pages/, Layouts/)
  public/        Web root (cPanel document root)
  routes/        web.php (Inertia) + api.php (/api/v1)
  docs/          Architecture, API, deployment
  deploy/        Host templates
```

## Local development (WAMP)

### Prerequisites

- PHP **8.2+** (developed with WAMP PHP 8.3.6)
- Composer, MySQL 8+, Node.js 20+

```powershell
$env:PATH = "C:\wamp64\bin\php\php8.3.6;C:\wamp64\bin\mysql\mysql8.3.0\bin;C:\composer;C:\Program Files\nodejs;" + $env:PATH
```

### Database

```sql
CREATE DATABASE advocate_suite CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### Setup

```powershell
copy .env.example .env   # if needed
php artisan key:generate
php artisan migrate:fresh --seed
npm install
npm run build            # or: npm run dev
php artisan serve        # http://localhost:8000
```

### Login (local seed, SEED_DEMO=false)

| Email | Password | Role |
|-------|----------|------|
| `admin@advocatesuite.local` | `Password@123` | Chamber owner |

Full demo dataset: set `SEED_DEMO=true` then re-seed (never in production).

## Documentation

- [Architecture](docs/ARCHITECTURE.md)
- [Deployment](docs/DEPLOYMENT.md)
- [Implementation status](docs/IMPLEMENTATION_STATUS.md)

## Production / cPanel note

Point the domain document root at `public/`. Build assets with `npm run build`. Run queue workers and the Laravel scheduler on the host.
