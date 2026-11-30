# Advocate Suite E2E (Playwright)

## Requirements

| Service | Command | URL |
|---------|---------|-----|
| Laravel API | `cd ../backend && php artisan serve` | http://localhost:8000 |
| Next.js app | `npm run dev` (this folder) | http://localhost:3000 |

Seed demo data once:

```bash
cd ../backend
php artisan migrate --force
php artisan db:seed --class=DemoSeeder
```

PHP **8.3+** recommended (project tested with 8.3.6).

## Run tests

From `resources/frontend/`:

```bash
npm run test:e2e
npm run test:e2e:ui
```

`playwright.config.ts` uses `reuseExistingServer: true` for the frontend dev server. If port 3000 is already in use, Playwright reuses it. The API must be started manually.

## Smoke (no servers)

```bash
npm run test:e2e:smoke
```

Prints requirements only; does not start processes.

## Demo accounts

| Email | Password |
|-------|----------|
| `ravi@advocatesuite.test` | `Password@123` |
| `client@advocatesuite.test` | `Password@123` |

Tests auto-skip when either server is down.