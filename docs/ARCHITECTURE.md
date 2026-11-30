# Architecture — Advocate Suite

## Product UI (what you developed)

```
Browser → Next.js resources/frontend/ (:3000 or app. subdomain)
              │  Sanctum cookies
              ▼
         Laravel /api/v1  (APP_URL)
```

The screens under `resources/frontend/src/app` are the product UI from project start.

`resources/js` Inertia pages are a **fallback shell only**, not the developed product.

## Live

- API: `https://priya.buildify360.com` (Laravel `public/`)
- UI: `https://app.priya.buildify360.com` (Node → `resources/frontend/`)  
  See `docs/CPANEL_OPTION_B.md`

## Auth

1. Open Next `/login`
2. `GET {API}/sanctum/csrf-cookie`
3. `POST /api/v1/auth/login`
4. Chamber dashboard in Next
