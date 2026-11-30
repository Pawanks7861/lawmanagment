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
- Build: `npm ci && npm run build`
- Restart the Node app

## Clear caches

```bash
php artisan config:clear
php artisan optimize:clear
```

See also `docs/LIVE_FULL_UI.md` and `docs/deploy/cpanel/README.md`.
