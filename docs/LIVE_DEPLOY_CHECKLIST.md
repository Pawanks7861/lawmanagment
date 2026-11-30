# Live deploy checklist (cPanel Option B)

Git does **not** ship `resources/frontend/.next/`. After every pull/deploy you must build Next on the server or Node will crash with:

`ENOENT: .../resources/frontend/.next/prerender-manifest.json`

Landing fix for dual-hat users (`has_chamber_workspace` + chamber-first `homePathForUser`) is on `main` from commit `b331cb9`. Redeploy **both** Laravel and the Node app.

## Paths (this host)

| Piece | Path / host |
|-------|-------------|
| App checkout | `~/priyalaw` (e.g. `/home/happyk682/priyalaw`) |
| Laravel public | `~/priyalaw/public` |
| Next app root | `~/priyalaw/resources/frontend` |
| API | `https://priya.buildify360.com` |
| UI | `https://app.priya.buildify360.com` |

## 1. Update code

cPanel **Git Version Control** → **Update from Remote** → **Deploy HEAD**,  
or:

```bash
cd ~/priyalaw
git pull origin main
```

## 2. Laravel (API)

```bash
cd ~/priyalaw
composer install --no-dev --optimize-autoloader --no-interaction
php artisan migrate --force
php artisan optimize:clear
```

Confirm live `.env` includes (do not commit secrets):

```env
APP_URL=https://priya.buildify360.com
FRONTEND_URL=https://app.priya.buildify360.com
SESSION_DOMAIN=.priya.buildify360.com
SANCTUM_STATEFUL_DOMAINS=app.priya.buildify360.com,priya.buildify360.com
TWO_FACTOR_ENABLED=false
```

(Set `TWO_FACTOR_ENABLED=true` only if platform admins must enroll TOTP.)

## 3. Next.js (UI) — required every deploy

cPanel → **Setup Node.js App** → enter the virtual environment, then:

```bash
cd ~/priyalaw/resources/frontend

# Prefer setting these in the Node app Environment UI:
# NODE_ENV=production
# NEXT_PUBLIC_API_URL=https://priya.buildify360.com
# PORT=3000

npm ci
npm run build

# Must exist or Node will exit with ENOENT:
test -f .next/prerender-manifest.json && echo "BUILD OK" || echo "BUILD FAILED"
```

Startup file: `server.js`  
Application root: `resources/frontend`

**Restart** the Node.js app in cPanel.

## 4. Smoke test

1. Hard-refresh login: `https://app.priya.buildify360.com/login`
2. Dual-hat Chamber Owner / Platform Admin → should land on **`/dashboard`**
3. Platform-only admin → **`/platform`**
4. `GET https://priya.buildify360.com/api/v1/auth/me` (while logged in) should include `has_chamber_workspace`

## 5. If Node still shows ENOENT

```bash
cd ~/priyalaw/resources/frontend
rm -rf .next
npm run build
# Restart Node app again
```

Do not point the Node app at the Laravel repo root; it must be `resources/frontend`.
