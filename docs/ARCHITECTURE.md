# Architecture — Advocate Suite

## What we keep

Everything you developed stays:

- Laravel domain / services / policies / `/api/v1`
- Database, seeders, permissions, Super Admin
- The full chamber product UI in `frontend/` (Next.js) — **not thrown away**

## How the UI is served (today)

| Layer | Role |
|-------|------|
| `frontend/` | **Your developed product UI** (all screens you built) |
| Laravel `:8010` / live domain | API + session + optional Inertia shell |
| Goal | Port those same screens into Inertia Vue under `resources/js/Pages` (tiwanaerp-style **delivery**), without dropping features |

```
Browser → frontend (:3000)  →  Laravel /api/v1  (Sanctum)
```

Changing “the frontend” means **moving** the Next screens into Inertia over time — not deleting the product and leaving empty lists.

## Target (tiwanaerp delivery)

Same product, one origin:

```
Browser → Laravel Inertia Pages (ported from frontend/)
```

Until that port is complete, `frontend/` remains the full UI you developed.

## Auth

- Full UI: `http://localhost:3000/login` → Sanctum → `/api/v1`
- Shell fallback: `http://localhost:8010/login` → Laravel session
