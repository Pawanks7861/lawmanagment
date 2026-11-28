# Architecture — Advocate Suite

## Overview

Advocate Suite is a multi-tenant Legal Practice Management System. **Laravel** owns business logic, validation, authorization, persistence, workflows, and audit logging.

The **primary browser UI** is the **Next.js SPA** in `frontend/` (Sanctum stateful cookies → `/api/v1`). A lightweight **Inertia + Vue** shell on the Laravel origin remains available for same-origin admin / shared-host fallbacks.

```
Browser  →  Next.js (:3000)  ──Sanctum cookies──►  Laravel /api/v1
                ▲
                └── FRONTEND_URL redirect from Laravel /

Optional: Browser → Laravel Inertia (/login, /dashboard, …)
```

## Principles

1. Laravel owns business rules; the UI never connects to MySQL.
2. Full product screens live in `frontend/` (chamber, portal, platform admin).
3. API version prefix: `/api/v1/`.
4. Controllers stay thin; Services/Actions hold transactions.
5. Chamber (organization) isolation on every tenant-owned query.
6. Matter-level authorization in addition to Spatie roles/permissions.
7. Platform Super Admin (`is_platform_admin` / `platform_super_admin`) bypasses Gate checks.

## Authentication

### Full UI (Next.js)

1. `GET {API}/sanctum/csrf-cookie`
2. `POST /api/v1/auth/login` with `X-XSRF-TOKEN`
3. `GET /api/v1/auth/me` → chamber / platform / portal home

### Lightweight UI (Inertia)

1. `GET /login` → Inertia `Auth/Login`
2. `POST /login` → session → `/dashboard`

## Multi-tenancy

- Each chamber is an isolated tenant (`chamber_id` on tenant tables).
- `EnsureChamberAccess` sets `current_chamber_id` from the authenticated user.
- Platform admins may pass `X-Chamber-Id` on API requests.

## Front-end structure

```
frontend/src/app/     Next.js App Router (chamber, portal, platform, auth)
resources/js/Pages/   Inertia pages (Auth, Dashboard, core CRUD shell)
```

## Deployment shape

- **API:** Laravel `public/` document root.
- **Full UI:** Node host for `frontend/` (`next start` or equivalent), with CORS + Sanctum stateful domains aligned to that origin.
- **Shell-only host:** Inertia build via root `npm run build` when `FRONTEND_URL` equals `APP_URL`.
