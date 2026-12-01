# cPanel Option B — Inertia + Vue 3 (single URL)

The product UI is **Laravel Inertia Vue 3**. Next.js is not part of this project anymore.

| Host | What runs |
|------|-----------|
| `priya.buildify360.com` | PHP / Laravel (`public/`) + Vite-built assets in `public/build` |

## Laravel `.env`

```env
APP_URL=https://priya.buildify360.com
FRONTEND_URL=https://priya.buildify360.com
SESSION_DOMAIN=priya.buildify360.com
SANCTUM_STATEFUL_DOMAINS=priya.buildify360.com
SESSION_SECURE_COOKIE=true
```

## Deploy

```bash
cd ~/priyalaw
git pull origin main
composer install --no-dev --optimize-autoloader --no-interaction
# Build assets where Node is available (local CI or cPanel Node once):
npm ci && npm run build
php artisan migrate --force
php artisan optimize:clear
```

Document root → `public/`.
