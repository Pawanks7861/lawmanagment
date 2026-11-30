# Advocate Suite

Laravel API + developed **Next.js** UI (under `resources/frontend/`).

## Project layout

```
app/  bootstrap/  config/  database/  docs/  lang/
public/  resources/  routes/  storage/  tests/
```

| Path | Role |
|------|------|
| `resources/frontend/` | Product UI (Next.js) — use this |
| `resources/js/` | Inertia shell only (not the product UI) |
| `docs/` | Architecture, cPanel Option B, deploy notes |

## Environment

Copy `.env.example` → `.env` (already shaped for local WAMP):

- `APP_URL=http://127.0.0.1:8000`
- `FRONTEND_URL=http://localhost:3000`
- `DB_DATABASE=advocate_suite`
- Session/cache: `SESSION_DRIVER=file`, `CACHE_STORE=file`, `QUEUE_CONNECTION=sync`

Next API base (`resources/frontend/.env.local`):

```env
NEXT_PUBLIC_API_URL=http://127.0.0.1:8000
```

## Run locally

```powershell
# Terminal 1 — Laravel API
php artisan serve --host=127.0.0.1 --port=8000

# Terminal 2 — developed UI
cd resources/frontend
npm install
npm run dev
```

Or from repo root: `npm run frontend:dev`

| Service | URL |
|---------|-----|
| **UI (login here)** | http://localhost:3000/login |
| Laravel API | http://127.0.0.1:8000 |

Do **not** use `http://127.0.0.1:8000/dashboard` for day-to-day work — that Inertia shell is not the developed frontend.

| Email | Password |
|-------|----------|
| `admin@advocatesuite.local` | `Password@123` |

## Live

Deploy Laravel on the main domain and Next on `app.` (Node root = `resources/frontend`, startup = `server.js`).

See `docs/CPANEL_OPTION_B.md` and `docs/LIVE_FULL_UI.md`.
