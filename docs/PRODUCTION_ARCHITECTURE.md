# Production Architecture — Advocate Suite

## Topology

```
Public HTTPS (Nginx)
        |
        |-- app.example.com  → Next.js (Node process / systemd / PM2)
        |
        |-- api.example.com  → Laravel public/ (PHP-FPM)
                       |
                       |-- MySQL (private network only)
                       |-- storage/app/private (documents)
                       |-- storage/app/backups (NOT web-exposed)
                       |-- queue workers (Supervisor)
                       |-- scheduler (cron: schedule:run)
                       |-- SMTP provider
```

Templates: `deploy/nginx/advocate-suite.conf`, `deploy/supervisor/advocate-queue.conf`, `deploy/systemd/advocate-next.service`.

## Runtime versions (project-constrained)

| Component | Constraint |
|-----------|------------|
| PHP | ^8.2 (local verified 8.3.6) |
| Laravel | 11.x (do not silent-upgrade to 12/13) |
| Node | 20+ recommended for Next 15 |
| Next.js | 15.x webpack production build |
| MySQL | 8.x |

## Explicit non-assumptions

- PHP-only shared hosting is **not** sufficient for Next.js App Router SSR.
- Mock court / mock AI must stay off in production by default.
- Architecture templates ≠ verified live deployment.

## Secrets

Store production secrets outside git (host secret manager / encrypted vault). Never commit real `.env` values. Never rotate `APP_KEY` on an existing production database without a planned re-encryption procedure.
