# Phase 7B — GO / NO-GO Release Matrix

**Date:** 2026-11-27  
**Decision:** **CONDITIONAL — Staging Only** (closer to controlled pilot; host/HTTPS/SMTP still block full GO)

Software + local restore proofs improved from Phase 7. **GO — Controlled Pilot** still requires an authorized staging host for HTTPS, cookie, worker, and (optionally approved) notification proofs.

---

## Mandatory pilot gates

| Requirement | Status | Evidence | Owner | Remaining risk | Required action |
|-------------|--------|----------|-------|----------------|-----------------|
| No unresolved unmitigated critical/exploitable security issue | **PASS** (mitigated) | SafeEmail + mail guard for CVE-2026-48019; npm audit 0; Symfony 7.4.24; `APP_DEBUG=false` for debug XSS | Eng | Laravel 11 has no vendor patch for remaining GHSAs — residual until Laravel 12.71+ | Schedule approved Laravel 12 upgrade project |
| HTTPS working | **BLOCKED** | No staging host | DevOps | Cookie/session over cleartext if misdeployed | Provision staging TLS |
| Secure authentication (Sanctum/CSRF/2FA) | **PASS** (local tests) | Laravel + Playwright auth flows | Eng | Staging cookie attributes unverified | Validate Secure/HttpOnly/SameSite on staging |
| Chamber isolation | **PASS** | Feature tests | Eng | — | Keep regression green |
| Private document protections | **PASS** | Quarantine/download gates tested | Eng | External AV optional | Keep require_clean_scan policy intentional |
| Financial data integrity | **PASS** | Invoice/payment tests + restore alloc match | Eng | — | — |
| Isolated restore passed | **PASS** | `PHASE_7B_RESTORE_VERIFICATION.md` | Eng | Local MySQL only; off-site copy TBD | Repeat on staging backup store |
| Queue/scheduler for required workflows | **PARTIAL** | Schedules defined; host workers **BLOCKED** | DevOps | Missed reminders if workers down | Supervisor + cron on staging |
| Essential notifications verified **or** approved safe alternative | **PASS** (alternative) | In-app notifications; SMTP **BLOCKED** | Product/Eng | No email until SMTP proven | Explicit pilot: in-app only unless SMTP verified |
| Critical end-to-end tests passed | **PASS** (local) | Playwright local; staging E2E **BLOCKED** | Eng | Env drift on real host | Run journeys on staging HTTPS |
| Monitoring configured | **PARTIAL** | Ops health endpoint (non-confidential) | DevOps | No host CPU/disk alerts | Wire host monitoring |
| Deployment rollback/recovery documented | **PASS** | `DEPLOYMENT.md`, runbooks, restore drill | Eng | Untested on target host | Execute staging cutover dry-run |

## Optional capabilities (not production blockers if core safe)

| Capability | Status | Notes |
|------------|--------|-------|
| Live court API | **NOT APPLICABLE** for pilot | Mock off in production; manual entry works |
| Paid AI | **NOT APPLICABLE** for pilot | Disabled by default; chamber consent required |
| Comprehensive case-law | **NOT APPLICABLE** | Optional |
| XLSX exports | **NOT APPLICABLE** | Optional |

## Decision rules

- **GO — Controlled Pilot:** all mandatory gates PASS (or explicitly approved safe alternative) **including** HTTPS + secure auth on a real staging/pilot host.  
- **CONDITIONAL — Staging Only:** core software + restore + security mitigations OK; host TLS/workers/SMTP incomplete. **← current**  
- **NO-GO:** isolation failure, secret exposure, or unmitigated exploitable critical without control — **not observed**.

## Path to GO — Controlled Pilot

1. Authorized staging host with PHP 8.3, Node 20+, MySQL, HTTPS.  
2. Verify cookie flags + Sanctum domains + login/2FA/portal over HTTPS.  
3. Supervisor queue workers + cron; restart drill.  
4. Re-run isolated restore against staging backup target (optional if policy accepts local restore proof + staging backup job).  
5. Confirm in-app-only notifications for pilot **or** complete SMTP inbox proof.  
6. Staging E2E of critical journeys.  
7. Update this matrix → **GO**.

**Production deploy:** still requires explicit user authorization (not performed).
