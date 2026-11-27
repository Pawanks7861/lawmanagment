# Phase 7C — Laravel 12 Upgrade Plan

**Date:** 2026-11-27  
**Baseline:** Laravel **11.57.1** on branch `main`  
**Evaluation branch:** `phase-7c/laravel-12-upgrade`  
**Target:** `laravel/framework` **^12.74** (≥**12.71** clears all Phase 7C advisories)  
**Merge / production:** **Not authorized** — evaluation only

## Official guide notes (11 → 12)

Source: https://laravel.com/docs/12.x/upgrade

| Change | Impact on Advocate Suite | Action |
|--------|--------------------------|--------|
| `laravel/framework` ^12.0 | Required | Bump + composer update |
| `phpunit/phpunit` ^11.0 | Required for L12 skeleton | Bump |
| Carbon 3 only | Low — L11 already on Carbon 3 in practice | Verify |
| `HasUuids` → UUIDv7 | None — app does not use `HasUuids` | N/A |
| Local disk default → `storage/app/private` | Low — `config/filesystems.php` already sets `local` root to `storage/app` and separate `private` disk | Keep explicit config |
| Image rule excludes SVG | Low — legal uploads prefer PDF/docs | Confirm upload rules |
| Nested `mergeIfMissing` | Low | Spot-check if used |
| Concurrency index mapping | None — no `Concurrency::run` usage found | N/A |
| Container default property resolution | Low | Watch DI failures in tests |

PHP **8.3.6** is supported by Laravel 12.

## Package compatibility (pre-upgrade review)

| Package | Baseline | L12 expectation |
|---------|----------|-----------------|
| laravel/sanctum | 4.4.0 | Compatible with illuminate 12 (4.x) |
| spatie/laravel-permission | 6.25.0 | Supports illuminate ^12 |
| barryvdh/laravel-dompdf | 3.1.2 | Compatible |
| pragmarx/google2fa + bacon/bacon-qr-code | Present | Framework-agnostic; re-test 2FA |
| nunomaduro/collision | ^8.0 | Keep; resolve if composer conflicts |
| laravel/tinker | ^2.9 | Update if required by solver |

## Application areas to re-verify after upgrade

Sanctum cookies · TOTP 2FA · Spatie permissions · chamber isolation · DomPDF · queues/scheduler · notifications · document quarantine · invoices/payments · state machines · court sync · AI services · middleware · Next.js API contracts

## Success criteria for evaluation branch

1. `composer audit` clean for laravel/framework advisories listed in Phase 7C  
2. Full Laravel test suite green (no suppressed failures)  
3. Migrations status unchanged / no forced production migrate  
4. TypeScript + Next build pass  
5. Playwright pass  
6. SafeEmail + MailSecurityServiceProvider **retained**

## Explicit non-actions

- No merge to `main` without approval  
- No production deploy  
- No MySQL database reset  
- No Next.js 16 upgrade unless separately justified  
