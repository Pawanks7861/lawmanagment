# Production Deployment Runbook

**Do not run destructive production steps without explicit authorization.**

## Pre-flight

1. `php artisan test`
2. `composer audit` (review residual advisories)
3. Frontend: `npx tsc --noEmit` then `npm run build` (webpack)
4. `npm audit` (do not `audit fix --force` to Next 16 without a project decision)
5. Confirm backup artifacts exist and off-box copy is recent
6. Review pending migrations (`php artisan migrate --pretend`)
7. Obtain deployment approval

## Release steps (controlled)

1. Put maintenance notice if required
2. Deploy backend revision; `composer install --no-dev -o` with PHP 8.3
3. Write `.env` from secrets (never regenerate `APP_KEY`)
4. `php artisan migrate --force` only after pretend + backup
5. `php artisan config:cache` / `route:cache` / `view:cache` when compatible
6. Restart PHP-FPM
7. Deploy frontend build; restart Next systemd/PM2 unit
8. Restart Supervisor queue workers
9. Confirm cron for `schedule:run`
10. Health: `/up`, `/api/v1/health`, authenticated `/api/v1/ops/health`
11. Smoke: login, matter open, hearing diary, document download of clean file, invoice view
12. `php artisan production:check-config --strict`

## Rollback / forward recovery

- Application code: redeploy previous git revision + restart workers
- Database: **migrations are not always reversible** — prefer forward fix; restore from encrypted dump only on isolated failure scenarios with approval
- Frontend: previous `.next` artifact + process restart

## This phase

No live production deployment was performed. Templates and local verification only.
