# Why live main URL shows the wrong UI

`https://priya.buildify360.com/dashboard` is the **Laravel Inertia shell**.

Your developed product UI is **Next.js** in `resources/frontend/`. It is **not** what cPanel serves from `public/` until you deploy Node.

## Fix (Option B)

### 1. Deploy Next on subdomain
- Create `app.priya.buildify360.com`
- cPanel → Setup Node.js App → root = `.../resources/frontend`, startup = `server.js`
- Env: `NEXT_PUBLIC_API_URL=https://priya.buildify360.com`
- `npm ci && npm run build` → Restart Node app
- Confirm: `https://app.priya.buildify360.com/login`

### 2. Point Laravel at that UI
In live `.env` on the **main** domain:

```env
APP_URL=https://priya.buildify360.com
FRONTEND_URL=https://app.priya.buildify360.com
SESSION_DOMAIN=.priya.buildify360.com
SANCTUM_STATEFUL_DOMAINS=app.priya.buildify360.com,priya.buildify360.com
```

Then:
```bash
php artisan config:clear
php artisan optimize:clear
```

After that, opening `https://priya.buildify360.com` redirects to the **real** Next login.

### 3. Until Node is up
Use the full UI at: **https://app.priya.buildify360.com/login**  
(or local **http://localhost:3000/login**)

Do not expect the developed Next screens on `priya.buildify360.com/dashboard` while `FRONTEND_URL` equals `APP_URL` and only PHP is running.
