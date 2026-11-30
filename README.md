# Advocate Suite

## Use the UI you developed

The product UI is **Next.js** under **`resources/frontend/`**.

| Service | URL |
|---------|-----|
| **Your UI (login here)** | http://localhost:3000/login |
| Laravel API | http://127.0.0.1:8010 |

Do **not** use `http://127.0.0.1:8010/dashboard` — that is only a temporary Inertia shell, not your developed frontend.

## Run locally

```powershell
# Terminal 1 — API
C:\wamp64\bin\php\php8.3.6\php.exe artisan serve --host=127.0.0.1 --port=8010

# Terminal 2 — your developed UI
cd resources/frontend
npm install
npm run dev
```

Open **http://localhost:3000/login**

| Email | Password |
|-------|----------|
| `admin@advocatesuite.local` | `Password@123` |

## Live (same developed UI)

cPanel needs Laravel on the main domain + Next on a subdomain (or reverse proxy) — see `docs/CPANEL_OPTION_B.md`.
The Inertia pages under `resources/js` are **not** a replacement for your Next UI.
