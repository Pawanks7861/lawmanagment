# Advocate Suite

**Product UI:** Laravel **Inertia + Vue 3** (single chamber product URL)  
**API:** `/api/v1` (Sanctum) — still available for integrations

There is **no separate Platform admin UI**. Everyone with a chamber lands on the chamber workspace (`/dashboard`). Client users use `/portal/dashboard`.

## Run locally

```powershell
npm install
npm run build
# or: npm run dev  (Vite)

php artisan serve --host=localhost --port=8000
```

Open **http://localhost:8000/login**

| Email | Password |
|-------|----------|
| `admin@advocatesuite.local` | `Password@123` |

## Live (cPanel)

1. Document root → `public/`
2. `composer install --no-dev -o`
3. `npm ci && npm run build` (on a machine with Node, then deploy `public/build`, **or** build on server)
4. `.env`: `FRONTEND_URL` = `APP_URL` (same domain)
5. `php artisan migrate --force` + `php artisan optimize:clear`

## Landing rules

| User | Destination |
|------|-------------|
| Chamber staff / owner (incl. dual-hat) | `/dashboard` |
| Client | `/portal/dashboard` |
