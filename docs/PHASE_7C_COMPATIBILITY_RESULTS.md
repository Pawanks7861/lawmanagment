# Phase 7C — Laravel 12 Compatibility Results

**Date:** 2026-11-27  
**Branch:** `phase-7c/laravel-12-upgrade` (evaluation only — **not merged**)  
**Baseline preserved on:** `main` @ Laravel 11.57.1

## Upgrade outcome

| Item | Result |
|------|--------|
| Target framework | **Laravel 12.74.0** |
| `composer update` | Succeeded (PowerShell may report exit 1 due to stderr audit notice; install completed) |
| `composer audit` | **No security vulnerability advisories found** |
| PHP | 8.3.6 — compatible |
| MySQL data | **Not reset**; `migrate:status` all Ran |
| SafeEmail / MailSecurityServiceProvider | **Retained** |

## Exact dependency changes (lockfile)

| Package | From | To |
|---------|------|-----|
| laravel/framework | 11.57.1 | **12.74.0** |
| laravel/sanctum | 4.4.0 | 4.5.0 |
| phpunit/phpunit | 10.5.67 | 11.5.58 |
| nunomaduro/collision | 8.5.0 | 8.9.6 |
| laravel/sail | 1.70.0 | 1.71.0 |
| laravel/prompts | 0.3.27 | 0.3.28 |
| guzzlehttp/guzzle | 7.16.5 | 7.17.0 |
| guzzlehttp/promises | 2.6.1 | 2.6.2 |
| guzzlehttp/psr7 | 2.13.5 | 2.13.6 |
| league/commonmark | 2.10.7 | 2.10.10 |
| vlucas/phpdotenv | 5.8.0 | 5.8.1 |
| symfony/console, finder, process, string, translation, yaml | 7.4.22–23 | 7.4.24 |
| phpunit/* / sebastian/* | PHPUnit 10 stack | PHPUnit 11 stack |
| (new) symfony/polyfill-php84 | — | 1.43.0 |
| (new) staabm/side-effects-detector | — | 1.0.5 |
| barryvdh/laravel-dompdf | 3.1.2 | unchanged |
| spatie/laravel-permission | 6.25.0 | unchanged |
| nesbot/carbon | 3.x | 3.15.1 |

`composer.json` constraint changes: `laravel/framework` `^11.0` → `^12.74`; `phpunit/phpunit` `^10.5` → `^11.0`.

## Breaking-change review vs app

| Guide item | App impact |
|------------|------------|
| HasUuids → v7 | Not used |
| Local disk default private | Explicit `filesystems.php` keeps `local` → `storage/app` |
| Carbon 3 | Already on Carbon 3 |
| Concurrency mapping | No usage |
| Image/SVG | No material upload rule change needed for legal PDFs |

## Laravel test suite (L12)

**118 passed (497 assertions)** — same count as Phase 7B baseline on L11.

Coverage includes auth, 2FA-related paths, chamber isolation, documents/quarantine, invoices/payments, hearings/prep, court/AI hardening, state machines, SafeEmail.

## Outstanding compatibility issues

**None observed** in automated suite after upgrade.

## Merge policy

Do **not** merge `phase-7c/laravel-12-upgrade` into `main` without explicit user approval. Staging host verification remains independent of this branch result.
