# Advocate Suite — Staging / production deploy templates

These files are **templates**. They do not prove a host is ready until applied and verified on an authorized server.

| Path | Purpose |
|------|---------|
| `nginx/advocate-suite.conf` | TLS reverse proxy for Next (`app.`) + Laravel public (`api.`) |
| `supervisor/advocate-queue.conf` | Queue workers with autorestart |
| `systemd/advocate-next.service` | Next.js production process |
| `systemd/advocate-queue.service` | Queue workers via systemd (alternative to Supervisor) |
| `cron/advocate-scheduler` | `* * * * * schedule:run` |

## Prerequisites checklist

See `docs/PHASE_7C_STAGING_CHECKLIST.md`.

## Do not

- Commit production secrets  
- Point document roots at `storage/app/private`  
- Enable court/AI mocks in production  
- Claim staging PASS without host evidence  
