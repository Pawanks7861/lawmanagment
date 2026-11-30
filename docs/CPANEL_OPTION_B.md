# cPanel Option B — Laravel + Next (developed UI)

Your developed frontend is Next.js in `resources/frontend/`. On cPanel that means:

| Host | What runs |
|------|-----------|
| `priya.buildify360.com` | PHP / Laravel (`public/`) |
| `app.priya.buildify360.com` | Node → `resources/frontend/` + `server.js` |

## Laravel `.env` (main domain)

```env
APP_URL=https://priya.buildify360.com
FRONTEND_URL=https://app.priya.buildify360.com
SESSION_DOMAIN=.priya.buildify360.com
SANCTUM_STATEFUL_DOMAINS=app.priya.buildify360.com,priya.buildify360.com
```

## Node app (app subdomain)

- Application root: `resources/frontend`
- Startup file: `server.js`
- Env: `NEXT_PUBLIC_API_URL=https://priya.buildify360.com`
- Build: `npm ci && npm run build` (**required after every git deploy** — `.next` is not in git)
- Restart the Node app
- Confirm: `test -f resources/frontend/.next/prerender-manifest.json`

If Node logs `ENOENT ... prerender-manifest.json`, the build step was skipped.

## Clear caches

```bash
php artisan config:clear
php artisan optimize:clear
```

Full host-specific steps: **`docs/LIVE_DEPLOY_CHECKLIST.md`**.  
Also: `docs/LIVE_FULL_UI.md`, `docs/deploy/cpanel/README.md`.
