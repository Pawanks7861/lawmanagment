# Architecture — Advocate Suite

## Overview

Advocate Suite follows the **tiwanaerp-style monolith**:

**Laravel owns everything on one origin.** The browser UI is **Inertia.js + Vue 3 + Vite**, served from the same Laravel app. There is **no separate Next.js frontend** and **no second UI port**.

```
Browser  →  Laravel (session auth + Inertia pages)
                │
                ├── routes/web.php
                ├── resources/js/Pages/*.vue
                └── /api/v1  (optional integrations / future clients)
                │
                ▼
             MySQL
```

## Principles

1. Laravel owns business rules; Vue never talks to MySQL.
2. Primary UI is Inertia (same pattern as tiwanaerp).
3. API `/api/v1` remains for integrations; the product UI does not depend on a separate SPA host.
4. Controllers stay thin; Services hold transactions.
5. Chamber isolation on tenant-owned queries.
6. Platform Super Admin bypasses Gate checks (`Gate::before`).

## Authentication

1. `GET /login` → Inertia `Auth/Login`
2. `POST /login` → session regenerate
3. `GET /dashboard` (middleware `auth`, `user.active`, `chamber`)

## Front-end structure

```
resources/js/
  Pages/          Inertia pages (Dashboard, Clients, Matters, …)
  Layouts/        AppLayout, GuestLayout
  Components/     Shared UI
  app.js          createInertiaApp + Ziggy
```

Build: `npm run build` → `public/build` (document root remains `public/`).

## Deployment

Single document root: `public/`. Point cPanel / Nginx at `public/`. No Node process is required at runtime after assets are built.
