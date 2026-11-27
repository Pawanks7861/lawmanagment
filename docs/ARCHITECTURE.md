# Architecture — Advocate Suite

## Overview

Advocate Suite is a multi-tenant Legal Practice Management System. **Laravel 11** owns all business logic, validation, authorization, persistence, workflows, and audit logging. **Next.js 15** (App Router) is the SPA/SSR frontend and talks to Laravel only through versioned REST APIs.

```
Browser (localhost:3000)
    │  cookie session + CSRF
    ▼
Next.js frontend
    │  credentials: include
    ▼
Laravel API (localhost:8000)  /api/v1/*
    │
    ▼
MySQL 8  +  private file storage
```

## Principles

1. Laravel owns business rules; Next.js never connects to MySQL.
2. No Blade/Inertia application UI.
3. API version prefix: `/api/v1/`.
4. Controllers stay thin; Services/Actions hold transactions.
5. Chamber (organization) isolation on every tenant-owned query.
6. Matter-level authorization in addition to Spatie roles/permissions.
7. No microservices for the core product.

## Authentication

First-party SPA authentication via **Laravel Sanctum** (stateful cookies):

1. `GET /sanctum/csrf-cookie`
2. `POST /api/v1/auth/login` with `X-XSRF-TOKEN`
3. Subsequent requests include session cookie + CSRF header

Credentials are **not** stored in `localStorage`.

### Cookie / CORS (local)

| Setting | Value |
|---------|-------|
| `FRONTEND_URL` | `http://localhost:3000` |
| `SANCTUM_STATEFUL_DOMAINS` | `localhost:3000,127.0.0.1:3000` |
| `SESSION_DOMAIN` | `localhost` |
| CORS `supports_credentials` | `true` |
| SameSite | `lax` (Laravel default) |

### Production subdomain sketch

- Frontend: `https://app.example.com`
- API: `https://api.example.com`
- `SESSION_DOMAIN=.example.com`
- `SANCTUM_STATEFUL_DOMAINS=app.example.com`
- HTTPS required; `SESSION_SECURE_COOKIE=true`

## Multi-tenancy

- Each chamber is an isolated tenant (`chamber_id` on tenant tables).
- Middleware `EnsureChamberAccess` resolves `current_chamber_id` from the authenticated user.
- Eloquent trait/scope `BelongsToChamber` constrains queries.
- Policies re-check chamber membership and matter assignment.

## Authorization

- **Spatie Laravel Permission** for chamber-scoped roles and custom permissions.
- Laravel Policies for model-level checks.
- Client portal users only see explicitly shared matters/documents.
- Platform super admin does **not** get default access to confidential legal documents.

## Backend layout

```
backend/app/
  Http/Controllers/Api/V1/
  Http/Requests/
  Http/Resources/
  Models/
  Policies/
  Services/
  Actions/
  Events/ Listeners/ Jobs/ Notifications/
  Enums/ Support/
```

## Frontend layout

```
frontend/src/
  app/(auth)/ (chamber)/ (client)/ (platform-admin)/
  components/ layout ui dashboard clients matters hearings documents finance
  lib/ api auth permissions validations utils
  types/
```

## Optional AI (later)

Provider adapters behind feature flags. Core product works with AI disabled. No automatic filing, no unreviewed authoritative deadlines, no private file upload to AI without consent.

## External court data

Adapter interface only: `manual` | `authorized_api` | `file_import`.  
No CAPTCHA bypass or unauthorized scraping. Application is fully usable without automatic court sync.
