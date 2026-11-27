# Phase 7C — Staging Infrastructure & Host Verification Checklist

**Date:** 2026-11-27  
**Host access this session:** **None** — all host items remain **BLOCKED** until an authorized staging server is available.

Templates: `deploy/` (nginx, supervisor, systemd, cron). Runbooks: `docs/DEPLOYMENT.md`, `docs/PRODUCTION_DEPLOYMENT_RUNBOOK.md`.

---

## A. Infrastructure prerequisites (before claim of readiness)

| Prerequisite | Status | Notes |
|--------------|--------|-------|
| Linux host (Ubuntu 22.04/24.04 or equiv.) | **BLOCKED** | Not provisioned here |
| PHP 8.3 FPM | **BLOCKED** | Local lab PHP 8.3.6 only |
| Node.js 20+ | **BLOCKED** | |
| MySQL 8 | **BLOCKED** | Local MySQL used for app/tests only |
| Nginx (or Apache) reverse proxy | **BLOCKED** | Template: `deploy/nginx/advocate-suite.conf` |
| HTTPS certificates (e.g. Let’s Encrypt) | **BLOCKED** | |
| Supervisor **or** systemd queue workers | **BLOCKED** | Templates under `deploy/supervisor`, `deploy/systemd` |
| Cron for `schedule:run` | **BLOCKED** | `deploy/cron/advocate-scheduler` |
| Private document storage outside web root | **CODE READY** | Host path/permissions unverified |
| Encrypted backup directory + off-box copy | **LOCAL PROOF** | Phase 7B restore; staging job unverified |
| Secrets via env/secret store (not git) | **BLOCKED** | |
| Log directory + disk monitoring | **BLOCKED** | |
| Firewall / restricted DB user | **BLOCKED** | |

---

## B. Executable host verification procedure

Use **fictional** chamber data only. Do not migrate or change a remote app without authorization.

| # | Check | How | Pass criteria |
|---|-------|-----|---------------|
| 1 | HTTPS certificate | `echo \| openssl s_client -connect api.example:443 -servername ...` | Valid chain, not expired |
| 2 | Secure cookies | Login; inspect `Set-Cookie` | `Secure`; `HttpOnly`; `SameSite=Lax` (or Strict if designed) |
| 3 | Sanctum auth | SPA login against staging origins | Session established; `/api/v1/me` 200 |
| 4 | CSRF | Mutating request without XSRF → 419; with token → OK | CSRF enforced |
| 5 | 2FA | Enroll + challenge + recovery code | Works over HTTPS |
| 6 | Worker process | `supervisorctl status` / `systemctl status advocate-queue@*` | Running; autorestart after kill |
| 7 | Scheduler | Trigger `schedule:run`; check log / `schedule:list` | Reminder/backup commands fire once |
| 8 | Encrypted backup | `php artisan backup:database --encrypt` | `.sql.enc` written off public web |
| 9 | Isolated restore | Restore into **separate** DB name | Counts match; production DB untouched |
| 10 | Documents | Upload + download authorized; quarantine blocked | No public URL leak |
| 11 | SMTP test | `php artisan mail:test` + **inbox proof** | Or keep SMTP **pending** / in-app only |
| 12 | Monitoring | Hit ops health (authorized); check logs | No confidential payloads; failed_jobs visible |
| 13 | Production-style build | `composer install --no-dev -o`; `npm ci && npm run build` | Deployed artifacts match |
| 14 | Browser E2E | Playwright against staging HTTPS origins | Critical journeys pass |

---

## C. Integration posture on staging

| Integration | Required posture |
|-------------|------------------|
| In-app notifications | **On** |
| SMTP | Disabled / pending until inbox verified |
| Court mock | **Off** in production-like env |
| Live court API | Off unless configured + authorized |
| AI mock | **Off** in production-like env |
| Paid AI | Off unless chamber consent + keys verified |
| Malware quarantine | **Enforced**; external scanner optional |

---

## D. Explicit statement

Completing a Laravel 12 upgrade on a local evaluation branch is **not** staging verification. Host items above must be evidenced on the real authorized server before GO.
