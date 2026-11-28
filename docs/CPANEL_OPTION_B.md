# cPanel Option B — Same full UI (Laravel + Next on one host)

Goal: keep the **developed Next.js UI** and Laravel API both on cPanel.

| Piece | Hostname (example) | Runtime |
|-------|--------------------|---------|
| Laravel API + `public/` | `https://priya.buildify360.com` | PHP 8.2+ |
| Full product UI | `https://app.priya.buildify360.com` | Node.js (cPanel “Setup Node.js App”) |

Users open **`https://app.priya.buildify360.com/login`**.

---

## 0. Prerequisites (check in cPanel first)

1. **Setup Node.js App** exists (Node 20+ preferred).  
   If your host has no Node selector, Option B is not available — use Vercel (Option A) instead.
2. SSL (AutoSSL) for both the main domain and the `app` subdomain.
3. Git or File Manager upload of this repo.

---

## 1. Laravel API (main domain)

1. Deploy the repo (e.g. `~/advocate-suite` or under `public_html` parent).
2. Domain / subdomain **document root** → `.../public` (not the repo root).
3. Create MySQL DB + user; set `.env` (see template below).
4. SSH or Terminal:

```bash
cd ~/path/to/lawmanagment
composer install --no-dev -o
php artisan key:generate          # first deploy only — never rotate later
php artisan migrate --force
php artisan db:seed --class=ProductionSeeder --force
php artisan config:clear
php artisan optimize:clear
```

5. Permissions: `storage/` and `bootstrap/cache/` writable.

### Laravel `.env` (Option B)

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://priya.buildify360.com
FRONTEND_URL=https://app.priya.buildify360.com

SESSION_DRIVER=database
SESSION_DOMAIN=.priya.buildify360.com
SESSION_SECURE_COOKIE=true
SESSION_SAME_SITE=lax

SANCTUM_STATEFUL_DOMAINS=app.priya.buildify360.com,priya.buildify360.com

DB_COLLATION=utf8mb4_unicode_ci
SEED_DEMO=false
```

`SESSION_DOMAIN` with a leading dot lets the session cookie work on both `priya` and `app.priya`.

---

## 2. Create the `app` subdomain

1. cPanel → **Domains / Subdomains** → create `app` → `app.priya.buildify360.com`.
2. Note the folder cPanel creates (you will point the Node app at `frontend/`, not necessarily that folder).
3. Enable AutoSSL for `app.priya.buildify360.com`.

---

## 3. Next.js UI (Node.js App)

1. cPanel → **Setup Node.js App** → **Create Application**
   - Node version: **20** (or 18+)
   - Application root: `path/to/lawmanagment/frontend`  
     (absolute path under your home, e.g. `advocate-suite/frontend`)
   - Application URL: `app.priya.buildify360.com`
   - Application startup file: `server.js` **or** use the start command below  
     (Passenger often wants `app.js`/`server.js`; Next usually uses `npm start`)
2. Environment variables in the Node app UI:

```env
NODE_ENV=production
NEXT_PUBLIC_API_URL=https://priya.buildify360.com
PORT=3000
```

(Use the port cPanel assigns if it shows one.)

3. In the Node app terminal / SSH:

```bash
cd ~/path/to/lawmanagment/frontend
npm ci
npm run build
```

4. Start / Restart the Node application in cPanel.

### If cPanel asks for a startup file

Create `frontend/server.js` (committed in repo) that runs Next in production — see that file. Set **Application startup file** to `server.js`.

---

## 4. Verify

1. `https://priya.buildify360.com/api/v1/health` → JSON `ok`
2. `https://app.priya.buildify360.com/login` → full Advocate Suite login
3. Sign in with seeded Super Admin  
4. Browser must not block third-party cookies; same parent domain + `SESSION_DOMAIN` should work

---

## 5. After code updates

```bash
# API
cd ~/path/to/lawmanagment
git pull
composer install --no-dev -o
php artisan migrate --force
php artisan optimize:clear

# UI
cd frontend
npm ci
npm run build
# Restart Node app in cPanel
```

---

## Common failures

| Symptom | Fix |
|---------|-----|
| Login CSRF / 419 | `SANCTUM_STATEFUL_DOMAINS` + `FRONTEND_URL` + `SESSION_DOMAIN=.priya.buildify360.com` |
| CORS error | `FRONTEND_URL` must be exactly `https://app.priya.buildify360.com` |
| Next 500 after deploy | Run `npm run build` on server; restart Node app |
| Offline / old PWA | Hard refresh; clear site data for the app subdomain |
| No “Setup Node.js App” | Host cannot do Option B — use Vercel (Option A) |

---

## Login URL (live)

**https://app.priya.buildify360.com/login**
