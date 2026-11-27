# Advocate Suite

Premium Legal Practice Management System for Indian advocates, chambers, and law firms.

**Practice • Manage • Grow**

## Stack

| Layer | Technology |
|-------|------------|
| Backend | Laravel 11, PHP 8.2+, MySQL 8+, Sanctum, Spatie Permission |
| Frontend | Next.js 15 (App Router), React 19, TypeScript, Tailwind CSS 4, shadcn/ui |
| Auth | First-party SPA cookie sessions (HTTP-only) + CSRF — no tokens in `localStorage` |

## Repository layout

```
lawmanagment/
  backend/     Laravel 11 REST API (`/api/v1`)
  frontend/    Next.js App Router application
  docs/        Architecture, API, deployment, status
```

## Local development (WAMP)

### Prerequisites

- PHP **8.2+** (this project was developed with WAMP PHP 8.3.6)
- Composer
- MySQL 8+
- Node.js 20+ and npm

```powershell
$env:PATH = "C:\wamp64\bin\php\php8.3.6;C:\wamp64\bin\mysql\mysql8.3.0\bin;C:\composer;C:\Program Files\nodejs;" + $env:PATH
```

### Database

```sql
CREATE DATABASE advocate_suite CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### Backend

```powershell
cd backend
copy .env.example .env   # if needed
php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve        # http://localhost:8000
```

### Frontend

```powershell
cd frontend
copy .env.example .env.local   # or use existing .env.local
npm install
npm run dev                    # http://localhost:3000
```

### Demo login (development only)

| Email | Password | Role |
|-------|----------|------|
| `ravi@advocatesuite.test` | `Password@123` | Chamber owner |
| `priya@advocatesuite.test` | `Password@123` | Junior advocate |
| `clerk@advocatesuite.test` | `Password@123` | Clerk |

Fictional seed data must **never** be loaded into production.

## Documentation

- [Architecture](docs/ARCHITECTURE.md)
- [Database schema](docs/DATABASE_SCHEMA.md)
- [Module workflows](docs/MODULE_WORKFLOWS.md)
- [Roles & permissions](docs/ROLES_PERMISSIONS.md)
- [API](docs/API.md)
- [Deployment](docs/DEPLOYMENT.md)
- [Implementation status](docs/IMPLEMENTATION_STATUS.md)
- [Test results](docs/TEST_RESULTS.md)
- [Security & limitations](docs/SECURITY_AND_LIMITATIONS.md)
- [Security (Phase 5)](docs/SECURITY.md)
- [Phase 5 audit](docs/PHASE_5_AUDIT.md)
- [Phase 5 test results](docs/PHASE_5_TEST_RESULTS.md)
- [State machine audit](docs/STATE_MACHINE_AUDIT.md)
- [State machine architecture](docs/STATE_MACHINE_ARCHITECTURE.md)
- [State machine transitions](docs/STATE_MACHINE_TRANSITIONS.md)
- [State machine test results](docs/STATE_MACHINE_TEST_RESULTS.md)

## Security notes

- Chamber (tenant) isolation is enforced in queries, policies, and middleware.
- Confidential documents are stored on the private disk (outside the public web root).
- Platform support access to client legal documents requires an explicit audited process (not default).
- This software does not constitute legal advice, GST certification, trust-accounting compliance, or DPDP certification.

## License

Proprietary — all rights reserved unless otherwise stated.
