# Phase 7 — Test Results

**Date:** 2026-11-27

## Baseline (pre-hardening)

| Suite | Result |
|-------|--------|
| Laravel | 103 passed (474) |
| TypeScript | Pass (Phase 6D) |
| Next.js webpack | Pass |
| Playwright | 31 passed |

## Dependency audits (executed)

| Tool | Result |
|------|--------|
| `composer audit` | Advisories present; Symfony 7.4.x patched to **7.4.24**; residual **Laravel 11** CRLF/signed-URL class advisories (no silent major upgrade) |
| `npm audit` | High: postcss via Next 15; force fix wants Next **16** — **not applied** |

## Post-hardening regression

| Suite | Result |
|-------|--------|
| Laravel `php artisan test` | **110 passed (489 assertions)** |
| New `Phase7ProductionHardeningTest` | 7 passed |
| TypeScript `tsc --noEmit` | **Pass** |
| Next.js webpack build | **Pass** |
| Playwright | **34 passed** (31 prior + 3 Phase 7) |

## Backup verification (local)

| Check | Result |
|-------|--------|
| `backup:files` + `backup:verify` | Pass |
| `backup:database` + `backup:verify` | Pass (local SQL dump) |
| Isolated restore to separate DB | **Not run** |

## SMTP

| Check | Result |
|-------|--------|
| `mail:test` command available | Pass |
| Inbox delivery proof | **Blocked** (no credentials) |

## Security tests added

- Security headers on `/api/v1/health`
- Cross-chamber matter read/write denied
- Infected document download forbidden
- Ops health auth + no matter leakage
- Production rejects AI mock provider
- Court mock off assertion for production config
