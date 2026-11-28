# Architecture — Advocate Suite

## Overview

Advocate Suite is a multi-tenant Legal Practice Management System. **Laravel** owns business logic, validation, authorization, persistence, workflows, and audit logging. The primary browser UI is **Inertia.js + Vue 3** served from the same Laravel origin (tiwanaerp-style monolith). Versioned **REST `/api/v1`** remains available for integrations and gradual migration of remaining screens.

```
Browser (localhost:8000)
    │  same-origin session
    ▼
Laravel (Inertia web + /api/v1)
    │
    ▼
MySQL 8  +  private file storage
```

## Principles

1. Laravel owns business rules; the Vue UI never connects to MySQL.
2. Primary UI is Inertia (not a separate Next.js SPA).
3. API version prefix: `/api/v1/` (kept during migration).
4. Controllers stay thin; Services/Actions hold transactions.
5. Chamber (organization) isolation on every tenant-owned query.
6. Matter-level authorization in addition to Spatie roles/permissions.
7. No microservices for the core product.

## Authentication

### Browser (Inertia)

Standard Laravel session auth:

1. `GET /login` → Inertia `Auth/Login`
2. `POST /login`
3. `GET /dashboard` (middleware `auth`, `user.active`, `chamber`)

### API (optional / legacy SPA clients)

Sanctum stateful cookies still supported for `/api/v1`:

1. `GET /sanctum/csrf-cookie`
2. `POST /api/v1/auth/login` with `X-XSRF-TOKEN`

## Multi-tenancy

- Each chamber is an isolated tenant (`chamber_id` on tenant tables).
- `EnsureChamberAccess` sets `current_chamber_id` from the authenticated user.
- Platform admins may pass `X-Chamber-Id` on API requests.

## Front-end structure

```
resources/js/
  Pages/          Inertia pages (Auth, Dashboard, …)
  Layouts/        AppLayout, GuestLayout
  app.js          createInertiaApp + Ziggy
```

## Deployment shape

Single document root: `public/`. Build assets with `npm run build`. No separate Node SSR process is required for the Inertia UI.
