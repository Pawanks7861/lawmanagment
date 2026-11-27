# Phase 6B — Implementation Plan

**Date:** 2026-11-27  
**Baseline (pre-6B):** Laravel **77 passed (309 assertions)** · Next.js webpack verified · Playwright **17 passed / 1 skipped**  
**After 6B:** Laravel **88 / 393** · Playwright **21 / 0 skipped** · webpack build pass — see `PHASE_6B_TEST_RESULTS.md`

## Reuse (do not rebuild)

| Area | Reuse |
|------|--------|
| Hearings + `HearingService` / transitions | Canonical `preparation_status` (`not_started`/`in_progress`/`ready`), outcome statuses, complete workflow |
| `HearingHistory` + `AuditLog` | Prep/outcome audit |
| Tasks + `hearing_id` + TaskChecklist | Preparation tasks appear in Tasks module |
| Documents (matter-scoped) + scan gates | Link by ID; no quarantine bypass |
| Court orders | Existing CRUD; Phase 6A proposals stay separate until accepted |
| Client updates | Draft → approve → publish; no auto-portal |
| Fee entries / expenses | Optional on complete; no auto-invoice |
| Reminders | Extend existing job windows + cache invalidation |
| Court updates dashboard | Phase 6A proposals on My Legal Day |

## Additive schema

1. `hearing_preparation_templates` + `hearing_preparation_template_items` (chamber-scoped, matter_category optional)
2. `hearing_preparation_items` (per hearing; optional `task_id` / `document_id`)
3. Hearing columns: `preparation_confirmed_at`, `preparation_confirmed_by`, `case_brief` (text)
4. Optional `hearing_preparation_document` pivot (hearing_id, document_id) for linked docs without duplicating files

## APIs

- `GET /my-legal-day` — aggregate today/tomorrow/filters
- Hearing prep: instantiate template, CRUD items, confirm ready, reopen
- Extend hearing show with prep progress + linked docs
- Reports: daily prep, advocate workload, single-hearing summary (+ PDF if export infra allows)

## Frontend

- `/my-legal-day` + sidebar entry
- Hearing detail tabs: Brief / Checklist / Orders / Documents / Tasks / Notes / Team
- Readiness indicator (progress ≠ Ready)
- Record outcome uses existing complete API

## Non-claims

No AI summaries. Checklist completion ≠ legal certification. Mock court updates remain unverified.
