# Phase 7B — Test Results

**Date:** 2026-11-27

## Local regression

| Suite | Command | Result |
|-------|---------|--------|
| Laravel | `php artisan test` (PHP 8.3.6) | **118 passed (497 assertions)** |
| SafeEmail unit | `--filter=SafeEmail` | **8 passed** |
| TypeScript | `npx tsc --noEmit` | **Pass** (exit 0) |
| Next.js webpack build | `npm run build` | **Pass** |
| npm audit | after postcss override | **0 vulnerabilities** |
| Playwright | `npx playwright test` | **34 passed** (`resources/frontend/playwright-phase7b.txt`) |

Baseline entering Phase 7B: 110 passed / 489 assertions. Delta = SafeEmail unit coverage (+8 tests / +8 assertions).

## Security / ops local proofs

| Check | Result |
|-------|--------|
| Encrypted DB backup | PASS (`*.sql.enc`) |
| File backup | PASS (17 files) |
| Isolated restore to `advocate_suite_restore_7b` | **PASS** (~6.1s) — see `PHASE_7B_RESTORE_VERIFICATION.md` |
| `backup:verify` on enc + zip | PASS |
| `schedule:list` | Hearing reminders, court-sync dispatcher, encrypted DB + file backups listed |
| Composer audit | 5 Laravel 11 advisories — mitigated/documented |
| PostCSS under Next 15 | 8.5.33; audit clean |

## Staging / host-dependent

| Area | Result |
|------|--------|
| HTTPS / Secure cookies on staging | **BLOCKED** (no host) |
| Staging E2E journeys 1–20 | **BLOCKED** (localhost Playwright ≠ staging) |
| SMTP inbox | **BLOCKED** |
| Supervisor workers on staging | **BLOCKED** |
| Live court / paid AI | Optional — not required for core pilot; mocks off in production config checks |

## Integration safety (code/config review)

| Area | Status |
|------|--------|
| Court mock disabled in production | Enforced via `production:check-config` + config default |
| AI optional / chamber consent | Prior Phase 6C controls; disabled by default for pilot |
| Malware quarantine gates | Feature-tested; external scanner optional/unavailable until verified |
| PWA static-only | Phase 6D/7 design; no confidential API cache |
| Ops health | No matter/client/financial payloads |

## Evidence files

- `docs/_p7b_laravel_final.txt`
- `docs/_p7b_next_build.txt`
- `docs/_p7b_npm_audit.txt`
- `backend/storage/app/backups/restore_7b/*`
