# Phase 7 — Production Readiness Audit

**Date:** 2026-11-27  
**Auditor role:** Application + dependency + ops readiness review  
**Baseline regression (executed):** Laravel **103 passed / 474 assertions** · prior Phase 6D: tsc pass · webpack pass · Playwright 31  

**Scope:** Hardening and deployability of the existing Laravel 11 + Next.js 15 Advocate Suite. No feature rebuild. No production data mutated during this audit.

---

## Executive summary

Advocate Suite is **functionally feature-complete for a controlled pilot** with AI and live court sync **disabled**. Several **mandatory production/ops controls are incomplete or unverified** on real infrastructure (encrypted backups + restore proof, durable workers on a target host, SMTP inbox proof, HTTPS cookie validation on a shared parent domain).

**Gate decision:** **CONDITIONAL — Staging Only** (see `docs/GO_NO_GO_ASSESSMENT.md`).

**Hardening applied in-repo:** security headers; court/AI production mock guards; Symfony **7.4.24**; backup/verify/mail/config Artisan commands; local DB+file backup verified; PWA offline.html shell-v2; ops health endpoint; deploy templates + runbooks.

---

## Evidence sources

| Check | Evidence |
|-------|----------|
| Laravel regression | `php artisan test` → 103 passed (474) on 2026-11-27 |
| Composer advisories | `composer audit` exit 4; installed `laravel/framework v11.57.1`, `symfony/*` 7.4.22–7.4.23 |
| npm advisories | `npm audit` → postcss via `next@15.5.29` (high); force fix wants Next 16 |
| Config | `backend/.env.example`, `config/session.php`, `config/cors.php`, `config/court_providers.php`, `routes/console.php`, `resources/frontend/public/sw.js` |
| Docs | `docs/SECURITY.md`, `docs/DEPLOYMENT.md`, Phase 6A–6D docs |
| Backups | No application backup/restore commands found under `backend/app` |
| Hosting access | No production/staging VPS credentials provided this session |

---

## Findings

### Critical blockers

| ID | Finding | Evidence | Notes |
|----|---------|----------|-------|
| C1 | **No verified database + private-file backup/restore** | No backup Artisan commands; no restore runbook evidence | Must exist and pass isolated restore before confidential pilot data |
| C2 | **Production/staging host not verified** | No live HTTPS, Secure cookies, reverse proxy, or worker supervisor proof on target infra | Templates alone ≠ verified hosting |
| C3 | **SMTP inbox delivery not verified** | `.env.example` `MAIL_MAILER=log` | May pilot with in-app notifications only if accepted; email reminders remain blocked |

### High priority

| ID | Finding | Evidence | Notes |
|----|---------|----------|-------|
| H1 | **Court mock defaults on** | `COURT_PROVIDER_MOCK_ENABLED` default `true` in `config/court_providers.php` | Must default off when `APP_ENV=production` |
| H2 | **AI mock allowed without prod guard** | Settings allow `provider=mock` | Production should reject mock unless explicitly overridden for QA hosts |
| H3 | **Malware scanner disabled** | `MALWARE_SCANNER_ENABLED=false` | Unscanned ≠ clean already gated; AV still recommended before wide untrusted uploads |
| H4 | **Symfony 7.4.x advisories** | Installed http-kernel/routing 7.4.23, mailer 7.4.22; advisories fixed in 7.4.24+ | Patch within minor line (no Laravel major) |
| H5 | **Laravel 11 CRLF email-rule advisory** | Composer lists CVE-2026-48019 covering `>=11.0.0,<12.0.0` | No Laravel 11 patch line in advisory; upgrading to Laravel 12 is a **major** — report separately, do not silent-upgrade |
| H6 | **PWA navigational fallback caches `/`** | `sw.js` network-first navigate → `caches.match("/")` | Risk of serving previously fetched shell; harden to dedicated public offline page only |
| H7 | **npm/postcss via Next 15** | `npm audit` high; `npm audit fix --force` → Next 16 | Do **not** force Next 16 in Phase 7; document residual risk |

### Medium priority

| ID | Finding | Evidence |
|----|---------|----------|
| M1 | Health payload still `0.1.0-phase0` | `HealthController` |
| M2 | No authenticated ops diagnostic endpoint | Only public `/api/v1/health` + `/up` |
| M3 | No retention/DPDP operational checklist implemented as product controls | Docs note non-certification only |
| M4 | Queue/scheduler defined in code but host supervisor/cron not verified | `routes/console.php` schedules exist |
| M5 | Session encrypt default false | `SESSION_ENCRYPT` |
| M6 | Cross-chamber isolation covered in module tests; dedicated Phase 7 attack matrix incomplete | Expand regression tests |

### Low priority

| ID | Finding | Evidence |
|----|---------|----------|
| L1 | XLSX exports absent | Phase 6D limitation |
| L2 | Health/version strings outdated | Cosmetics |
| L3 | Abandoned package policy Composer 2.7 warning | Informational |

### External dependencies (not falsely marked complete)

| ID | Dependency | Status |
|----|------------|--------|
| E1 | Live Indian court API | Not configured |
| E2 | Live paid AI provider | Mock/QA only unless chamber credentials + privacy review |
| E3 | Indian case-law corpus | Not connected |
| E4 | Production SMTP | Pending credentials + inbox proof |
| E5 | HTTP malware gateway | Pending |
| E6 | Independent DPDP/legal certification | Out of scope for engineering alone |
| E7 | Authorized production deployment | Not performed this phase |

---

## What already looks solid (preserve)

- Sanctum SPA cookies + CSRF (do not disable)
- Spatie roles/policies + chamber middleware
- Matter access helpers / portal IDOR → 404 patterns
- Document quarantine scan states (null scanner never marks clean)
- Decimal Money / invoice state machine
- Platform admin boundary (no chamber legal dumps)
- AI/court optional with encryption patterns documented
- PWA does not cache `/api`, Sanctum, exports, documents paths
- Automated regression suite green at Phase 6D baseline

---

## Stage plan impact

| Stage | Action from this audit |
|-------|------------------------|
| 2 | Prod defaults for mock court/AI; SW offline page; security tests; Symfony patch update |
| 3 | Env examples, Nginx/Supervisor templates, config:validate, deployment runbook |
| 4 | Backup commands + isolated restore drill |
| 5 | Queue/scheduler ops docs + SMTP diagnostic (inbox pending external) |
| 6 | Court/AI/PWA production safety switches |
| 7 | Ops health, logging guidance, incident response |
| 8–10 | Staging checklist, pilot plan, GO/NO-GO |

---

## Non-claims

This audit is **not** a penetration-test certification, **not** DPDP legal advice, and **not** evidence of a live production deployment.
