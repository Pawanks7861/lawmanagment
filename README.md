# Advocate Suite

**Product UI:** Laravel **Inertia + Vue 3** (single URL)  
**API:** `/api/v1` (Sanctum) — still available for integrations

Next.js has been removed. All chamber, platform, and portal modules ship as Inertia Vue pages under `resources/js/Pages`.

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

Dual-hat Chamber Owner + Platform Admin lands on **`/dashboard`**. Platform console: **`/platform`**.

## Live (cPanel)

1. Document root → `public/`
2. `composer install --no-dev -o`
3. `npm ci && npm run build` (on a machine with Node, then deploy `public/build`, **or** build on server)
4. `.env`: `FRONTEND_URL` = `APP_URL` (same domain)
5. `php artisan migrate --force` + `php artisan optimize:clear`

No Node.js long-running app / `app.` subdomain required for the UI.

## Landing rules

| User | Destination |
|------|-------------|
| Chamber owner / staff (incl. dual-hat) | `/dashboard` |
| Platform-only admin | `/platform` |
| Client | `/portal/dashboard` |
