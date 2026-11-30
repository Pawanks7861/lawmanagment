# Why live shows the wrong UI or Node crashes

## Wrong screens on the main domain

`https://priya.buildify360.com` is Laravel only. The product UI is Next.js under `resources/frontend/`.

Use Option B: Next on `app.` + Laravel `FRONTEND_URL` pointing at it. See `docs/CPANEL_OPTION_B.md`.

## Node crash: missing prerender-manifest.json

```
ENOENT: .../resources/frontend/.next/prerender-manifest.json
```

Means **`npm run build` was not run** (or `.next` was deleted) on the server after deploy. Git never contains `.next`.

Fix: see **`docs/LIVE_DEPLOY_CHECKLIST.md`** §3.

## Dual-hat login landing

Chamber Owner + Platform Admin should land on **`/dashboard`**, not `/platform`.

Requires deployed API (`has_chamber_workspace` on `/api/v1/auth/me`) **and** a rebuilt Next app (`b331cb9`+).
