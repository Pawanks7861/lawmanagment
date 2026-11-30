# Advocate Suite — Staging / production deploy templates

These files are **templates**. They do not prove a host is ready until applied and verified on an authorized server.

| Path | Purpose |
|------|---------|
| `cpanel/README.md` | cPanel Option B (Laravel + Next subdomain) |
| `nginx/advocate-suite.conf` | TLS for Laravel `public/` |
| `supervisor/advocate-queue.conf` | Queue workers with autorestart |
| `systemd/advocate-queue.service` | Queue workers via systemd |
| `systemd/advocate-next.service` | Optional VPS Next unit (cPanel uses Node selector) |
| `cron/advocate-scheduler` | `* * * * * schedule:run` |

Full UI on cPanel: see **`docs/CPANEL_OPTION_B.md`**.

## Prerequisites checklist

See `docs/PHASE_7C_STAGING_CHECKLIST.md` (paths may still mention historical `backend/` layout).

## Do not

- Commit production secrets  
- Point document roots at `storage/app/private`  
- Enable court/AI mocks in production  
- Claim staging PASS without host evidence  
