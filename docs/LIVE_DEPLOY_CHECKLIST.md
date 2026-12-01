# Live deploy checklist

## Before deploy

- [ ] `.env`: `APP_URL` and `FRONTEND_URL` are the same public URL
- [ ] `SESSION_DOMAIN` / `SANCTUM_STATEFUL_DOMAINS` match the host
- [ ] Database credentials and `APP_KEY` set

## Build

Build **from repo root** (Inertia + Vite):

```bash
composer install --no-dev -o
npm ci
npm run build
php artisan migrate --force
php artisan optimize:clear
```

## Document root

Point the vhost / cPanel domain at `public/`.

## Smoke test

- [ ] `/login` renders
- [ ] Chamber login → `/dashboard` with sidebar modules
- [ ] `/clients`, `/matters`, `/hearings`, `/tasks`, `/fees` load
- [ ] `/platform` redirects to `/dashboard` (no Platform UI)
- [ ] No Node / Next.js process required

You do **not** need a Next.js Node app for the product UI.
