# Hearing Preparation Workflow (Phase 6B)

## End-to-end path

**My Legal Day → Hearing → Prepare Hearing → Checklist / Tasks / Docs → Confirm Ready → Attend court → Record Outcome → Follow-ups → Client update draft**

## My Legal Day

`GET /api/v1/my-legal-day` aggregates authorized hearings, prep gaps, filing deadlines, tasks, documents pending review, and Phase 6A court sync proposals (still unverified until accepted).

Filters: `range` (today|tomorrow|week|custom), `advocate_id`, `court_id`, `matter_id`, `preparation_status`, `team_view`.

## Preparation workspace

`GET /api/v1/hearings/{id}/preparation` returns brief context, checklist, linked documents, orders, hearing-linked tasks, pending court proposals, previous hearing, and progress metadata.

### Checklist

1. `POST .../preparation/instantiate` — load chamber template (default or category-specific). Idempotent reject if items already exist.
2. Assign / complete items via `PATCH .../preparation/items/{item}`.
3. Optional `create_task` creates a normal `tasks` row with `hearing_id` (no duplicate task table).
4. Link existing documents via `POST .../preparation/documents` (infected/quarantined blocked).

### Readiness

Progress indicator ≠ Ready. Ready requires:

1. All **required** checklist items completed.
2. Authorized user calls `POST .../preparation/confirm-ready`.

`POST .../preparation/reopen` returns preparation to `in_progress` and clears confirmation stamps. Completed checklist item history is preserved.

### After hearing

`POST /api/v1/hearings/{id}/complete` via `HearingService`:

- Records outcome + matter timeline
- Optional follow-up tasks and fee/expense (no auto-invoice)
- Optional next hearing as a **new** record when `confirm_next_hearing_date` is true
- Invalidates obsolete reminder cache keys

Client update: `POST .../preparation/client-update-draft` creates `status=draft`, `visible_to_client=false`. Publish only through existing Client Updates approval.

## Reminders

Existing `SendUpcomingHearingReminders` job also sends `HearingPreparationNotReadyReminder` for day_before/preparation windows when prep ≠ ready. Dedupe key: `hearing-reminder:prep-not-ready:{hearing}:{advocate}:{timestamp}`.

## Reports

- `GET /reports/hearing-preparation-daily`
- `GET /reports/hearing-preparation-workload`
- `GET /reports/hearing-preparation/{hearing}`

Internal notes stay chamber-side; do not export to the client portal automatically.

## Non-claims

No AI legal summary. Checklist completion is not legal certification that a case is ready for court. Mock/unverified court updates are never treated as confirmed.
