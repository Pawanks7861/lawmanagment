# Advocate Suite

**Only UI:** Next.js in `resources/frontend/`  
**Backend:** Laravel API + Sanctum (`APP_URL`)

Laravel no longer serves an Inertia/Vue UI. Visiting `APP_URL` redirects to `FRONTEND_URL`.

## Project layout

```
app/  bootstrap/  config/  database/  docs/  lang/
public/  resources/  routes/  storage/  tests/
```

| Path | Role |
|------|------|
| `resources/frontend/` | **Product UI** (Next.js) |
| `routes/api.php` | JSON API |
| `routes/web.php` | Redirects browser traffic to Next |

## Environment

```env
APP_URL=http://localhost:8000
FRONTEND_URL=http://localhost:3000
```

`resources/frontend/.env.local`:

```env
NEXT_PUBLIC_API_URL=http://localhost:8000
```

Use the same hostname (`localhost` or `127.0.0.1`) for both — mixing them causes CSRF errors.

## Run locally

```powershell
# Terminal 1 — API
php artisan serve --host=localhost --port=8000

# Terminal 2 — UI
cd resources/frontend
npm install
npm run dev
```

Or from repo root: `npm run frontend:dev`

| Service | URL |
|---------|-----|
| **UI (login here)** | http://localhost:3000/login |
| Laravel API | http://localhost:8000 |

| Email | Password |
|-------|----------|
| `admin@advocatesuite.local` | `Password@123` |

## Live

Laravel on the main domain; Next on `app.` (Node root = `resources/frontend`, startup = `server.js`).  
See `docs/CPANEL_OPTION_B.md`.
