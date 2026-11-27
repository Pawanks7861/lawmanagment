# Phase 6A — Implementation Plan

**Date:** 2026-11-27  
**Baseline before changes:** Laravel **72 passed (256 assertions)** · Next.js webpack build previously verified · Playwright **15 passed / 1 skipped**

## 1. Existing architecture (reuse)

| Area | Reuse |
|------|--------|
| `court_cases`, `CourtCaseController`, parties | Local identity; Matter policy auth |
| `HearingService` + reminder invalidation | Apply accepted hearing-date changes |
| `CourtOrder` + document storage/scan | Order discovery metadata / optional files |
| `CauseListImportService` + `import_key` | File provider; do not alter idempotency |
| `integration_connections`, `external_sync_runs`, `external_source_records` | Connection/sync provenance |
| Integration status enums + transition services | Replace stub `testConnection()` with real provider checks |
| `app_notifications`, user prefs | Court-update alerts |
| `audit_logs` | Link/unlink/sync/accept/reject |

**No scraping / eCourts clients exist.** Cause-list controllers already forbid unauthorized scraping.

## 2. Existing court fields

`court_cases`: chamber, matter, court, case_number, cnr_number, title, case_type, status, filing_date.  
Hearings: scheduled_at, courtroom, listing_status, court_date_verified, metadata, histories.  
Orders: matter/case/hearing, title, order_date, file_path.  
Cause lists: source_type (`manual` / `file_import` / `authorized_api`), import_key.

## 3. Gaps

- No provider interface / adapters / registry  
- No Integration HTTP API or Settings UI  
- `testConnection()` always returns `true` (stub)  
- No external case link, sync proposals, or review workflow  
- No `integrations.*` permissions  
- Credentials not encrypted at rest  

## 4. Required additive database changes

1. Extend `integration_connections`: `provider_type`, `last_tested_at`, `last_synced_at`, `last_error`, `auto_sync_enabled`, `sync_interval_minutes`  
2. Extend `external_sync_runs`: `court_case_id`, `trigger`, `error_message`  
3. New `court_case_external_links` (unique chamber+case+connection; external_id; link metadata; timestamps)  
4. New `court_sync_proposals` (field, old/new values, status pending/accepted/rejected, sync_run_id, source provenance)  

Do **not** reset/truncate MySQL. Do not replace existing case/hearing/order/cause-list tables.

## 5. API design (chamber-scoped)

| Method | Path | Purpose |
|--------|------|---------|
| GET/POST | `/integrations` | List/create connections |
| GET/PATCH | `/integrations/{id}` | Show/update (settings; credentials write-only) |
| POST | `/integrations/{id}/test` | Real provider test → connected/error |
| POST | `/integrations/{id}/enable\|disable` | Status transitions |
| GET | `/integrations/{id}/logs` | Sync runs |
| GET | `/integrations/catalog` | Available provider types + capabilities |
| POST | `/court-cases/{id}/external-links` | Link after confirmed match |
| DELETE | `/court-cases/{id}/external-links/{link}` | Unlink + audit |
| POST | `/court-cases/{id}/external-search` | Provider search (ambiguous → review) |
| POST | `/court-cases/{id}/sync` | Manual sync → proposals |
| GET | `/court-cases/{id}/sync-proposals` | Pending/history |
| POST | `/court-cases/{id}/sync-proposals/{id}/accept\|reject` | Apply via domain services |
| GET | `/court-cases/{id}/sync-runs` | Per-case history |
| GET | `/dashboard/court-updates` | Attention summary |

## 6. Provider architecture

`CourtDataProviderInterface` + registry:

| Key | Type | Live remote? |
|-----|------|----------------|
| `manual` | Always on | No — local entry only |
| `file_import` | Reuses cause-list import | No remote court API |
| `mock` | Dev/test fixtures | Fictional; never labelled “live court” |
| `authorized_external` | Configurable HTTPS allowlist skeleton | Pending credentials + contract |

Unsupported ops throw typed `UnsupportedProviderOperationException`.

## 7. Security

- Chamber + Matter authorization on all case sync routes  
- Encrypt credentials (`encrypted:array`); never return secrets to Next.js  
- SSRF: allowlist hostnames for external base URLs; HTTPS only  
- No auto-apply of hearing dates / dispositions / deadlines  
- Client portal: no unverified court-update notifications  
- Platform admin: no matter payload via integration routes  

## 8. Development stages

1. Plan (this doc)  
2. Provider framework + migrations + permissions  
3. Linking + search  
4. Sync engine + jobs  
5. Review/accept/reject + reminders  
6. Orders + cause-list reuse  
7. Notifications + dashboard  
8. Tests + docs  

## 9. Explicit non-claims

Not “live court integrated” until a specific authorized provider is configured and successfully tested. Mock data is test-only. Manual/file remain the production-safe defaults.
