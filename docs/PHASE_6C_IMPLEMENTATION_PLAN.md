# Phase 6C — Implementation Plan

**Date:** 2026-11-27  
**Baseline:** Laravel **88 passed (393 assertions)** · Phase 6B confirmed present · No prior AI code · No OpenAI SDK in composer

## Phase 6B status (verified)

Present and reusable:
- `MyLegalDayService` / `/my-legal-day`
- `HearingPreparationService` + checklist templates/items
- Hearing detail **Prepare Hearing** tab
- Prep confirm-ready / reopen / client-update draft
- Prep reminders + reports

AI hearing features will integrate into these APIs/UI — not invent 6B.

## Reuse

| Area | Reuse |
|------|--------|
| Court orders | `CourtOrder` + policies; summaries never overwrite originals |
| Documents / scan gates | `DocumentPolicy`, `DocumentMalwareService` |
| Generated drafts | `GenerateDocumentService` + status transitions |
| Templates | Existing document templates |
| Tasks | Existing Task create (advocate confirms AI suggestions) |
| Credentials pattern | Same as `IntegrationConnection` (`encrypted:array`, hidden) |
| Audit | `AuditLog` |
| Queues | Laravel jobs for heavy generation |

## Provider architecture

- `AIProviderInterface` + manager
- **disabled** (default) · **mock** (tests/dev) · **openai_compatible** (documented Chat Completions HTTP API via Laravel `Http`)
- No hardcoded keys; chamber settings encrypted
- App works fully with AI disabled

## Data flow

Authorize → extract authorized text → chunk/retrieve (MySQL) → provider with minimized context → validate source IDs → draft output → human review → optional save via existing services

## Migrations (additive)

`ai_settings`, `ai_conversations`, `ai_messages`, `ai_generation_requests`, `ai_document_chunks`, `ai_research_sources`, `ai_usage_records`

## External blockers

- Live OpenAI/Azure requires chamber credentials + network allowlist
- No comprehensive Indian case-law database bundled; research uses chamber-registered / fixture sources only
- Scanned PDF OCR only when configured; otherwise explicit extraction failure

## Testing

Mock + disabled modes in Feature tests; Playwright for settings/assistant/disabled UI; no paid live API in CI.
