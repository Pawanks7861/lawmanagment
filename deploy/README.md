# Advocate Suite — Staging / production deploy templates

These files are **templates**. They do not prove a host is ready until applied and verified on an authorized server.

| Path | Purpose |
|------|---------|
| `nginx/advocate-suite.conf` | TLS for Laravel `public/` (Inertia + `/api`) |
| `supervisor/advocate-queue.conf` | Queue workers with autorestart |
| `systemd/advocate-queue.service` | Queue workers via systemd |
| `cron/advocate-scheduler` | `* * * * * schedule:run` |

> Note: `advocate-next.service` is obsolete after the Inertia monolith migration. Prefer a single PHP-FPM site with Vite-built assets in `public/build`.

## Prerequisites checklist

See `docs/PHASE_7C_STAGING_CHECKLIST.md` (paths may still mention historical `backend/` layout).

## Do not

- Commit production secrets  
- Point document roots at `storage/app/private`  
- Enable court/AI mocks in production  
- Claim staging PASS without host evidence  
