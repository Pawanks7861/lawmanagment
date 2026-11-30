# Architecture — Advocate Suite

## Single URL (tiwanaerp-style)

One origin serves the whole product:

```
Browser → https://priya.buildify360.com
              │
              ├── Inertia Vue pages (resources/js/Pages)
              ├── Session login (/login)
              └── /api/v1 (optional integrations)
              │
              ▼
           MySQL
```

There is **no second live URL** for the UI. `FRONTEND_URL` must equal `APP_URL`.

## Stack

| Layer | Technology |
|-------|------------|
| UI | Laravel + Inertia.js + Vue 3 + Vite |
| Auth | Laravel session |
| API | `/api/v1` kept for integrations |
| Data | MySQL, Spatie Permission |

## `frontend/` folder

The historical Next.js app under `frontend/` is **reference only** (screen designs / flows to port). It is **not** required to run local or live. Live uses Inertia only.

## Auth flow

1. `GET /login` → Inertia login  
2. `POST /login` → session  
3. `GET /dashboard` → chamber shell  

## Deploy

Document root → `public/`. Build assets: `npm run build` at repo root. No Node process at runtime.
