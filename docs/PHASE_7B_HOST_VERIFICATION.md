# Phase 7B — Target Host Verification

**Date:** 2026-11-27  
**Status:** **BLOCKED — no authorized staging host or credentials available in this session**

## Principle

Hosting checks are **not** marked PASS without accessing and verifying the actual target environment. Local WAMP is development infrastructure only.

## Checklist (to complete on chosen staging host)

| Requirement | Status | Evidence / notes |
|-------------|--------|------------------|
| Supported PHP runtime (8.2+/8.3 preferred) | **NOT VERIFIED** | Local lab: PHP 8.3.6 only |
| Supported Node.js runtime (20+) | **NOT VERIFIED** | Local lab only |
| MySQL 8 | **NOT VERIFIED** (local MySQL 8.3 used for restore drill) | Staging instance TBD |
| HTTPS / valid certificate | **BLOCKED** | No staging URL |
| Nginx/Apache reverse proxy | **BLOCKED** | Templates in `deploy/` and `docs/DEPLOYMENT.md` |
| Background queue workers (Supervisor/systemd) | **BLOCKED** | Templates only |
| Cron / scheduler | **BLOCKED** | `routes/console.php` schedules exist; host cron not verified |
| Private document storage (non-public) | **CODE READY** | `storage/app/private`; host path/permissions unverified |
| Backup storage (encrypted, off-box preferred) | **LOCAL PROOF** | Encrypted dump + file zip; remote backup store TBD |
| Monitoring / alerts | **PARTIAL** | `/api/v1/ops/health` (authz, no confidential payloads); host CPU/disk alerts TBD |
| Secure environment secrets | **BLOCKED** | Do not store production passwords in repo; use host secret store |

## Staging HTTPS & authentication (Stage 3) — blocked

Cannot verify on an authorized staging host:

1. Certificate validity  
2. `APP_URL` / frontend origin  
3. Sanctum stateful domains  
4. Session cookie domain  
5. Secure / HttpOnly / SameSite  
6. CSRF, login/logout, TOTP 2FA, client portal, chamber isolation over HTTPS  

**Local automated coverage** (not a substitute for staging HTTPS): Laravel feature tests + Playwright on localhost HTTP.

## Queue & scheduler (Stage 4) — blocked on host

| Item | Code / template | Host proof |
|------|-----------------|------------|
| `queue:work` + Supervisor | `deploy/` templates | **BLOCKED** |
| `schedule:run` cron | Documented | **BLOCKED** |
| Hearing/deadline/backup/notification schedules | Defined in `routes/console.php` | Not executed on staging |
| Failed job handling | DB `failed_jobs` + ops health | Host worker restart drill **BLOCKED** |
| Multi-server schedule locking | Laravel scheduler mutex (single scheduler host recommended) | Document in runbook when host known |

## When infrastructure is chosen

1. Provision staging matching `docs/DEPLOYMENT.md` / `docs/PRODUCTION_DEPLOYMENT_RUNBOOK.md`.  
2. Fill this document with command output (TLS, cookie headers, `supervisorctl status`, cron, `ops/health`).  
3. Re-run Stage 8 E2E against the staging origin.  
4. Do **not** place production passwords in git.

## Local lab note (non-staging)

WAMP local stack used for development and isolated restore only. It does **not** satisfy staging host readiness.
