# Core Module Completion Audit — Advocate Suite

Last updated: 2026-11-27

## Method

Inspected Next.js routes, Laravel `/api/v1` routes, models/services, `docs/IMPLEMENTATION_STATUS.md`, placeholders (`coming soon`, stubs, TODO), and prior invoice/document work.

## Findings summary

| Area | Status | Gap type | Priority |
|------|--------|----------|----------|
| Matters → Court Cases list | Placeholder page | Frontend missing | P0 |
| Matter tabs: parties/orders/team/timeline | EmptyState stubs | Frontend disconnected | P0 |
| Hearing reminders | Job exists, not scheduled/registered | Incomplete workflow | P1 |
| Invoices create + record payment | Wired (prior fix) | Verify only | Done* |
| Document Generate Draft | Wired (prior fix) | Verify only | Done* |
| Client detail Documents/Fees tabs | Stub tabs | Frontend missing | P2 |
| Cause list import commit | Preview stub only | Incomplete workflow | P2 |
| Court case edit UI | Read-only detail | Frontend missing | P1 |
| Platform admin | Read-only | Thin module | P2 |
| Settings integrations copy | Overstated | Frontend/copy | P3 |
| CourtCaseParty model | Husk | DB/API incomplete | P3 |
| Phase 6 AI / eCourts | Not started | Out of scope | P3 |

\*Prior session delivered Create Invoice, Record Payment, Generate Draft → editor → PDF.

## Reusable Court Case stack

- API: `GET/POST/PUT/PATCH/DELETE /api/v1/court-cases`
- `CourtCaseController`, `CourtCaseService`, `CourtCase` model, Form Requests, Resource
- Nested UI: `matters/[id]/cases/new`, `matters/[id]/cases/[caseId]`
- Broken nav: `matters/court-cases/page.tsx` → `PlaceholderPage`

## Matter tab backend already available

- Parties: matter show + `PartyController` / create-time parties
- Orders: `/api/v1/court-orders`
- Team: `matters/{matter}/assignments`
- Timeline: `events` on matter show

## Hearing reminders

- Present: `SendUpcomingHearingReminders`, `UpcomingHearingReminder`, stub listener
- Missing: scheduler registration, event wiring, obsolete-reminder invalidation on reschedule
