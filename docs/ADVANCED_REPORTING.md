# Advanced Reporting (Phase 6D)

Operational chamber reports for practice management. **Not statutory accounting certification.**

## Case reports

| Report | Endpoint |
|--------|----------|
| Matters summary | `GET /api/v1/reports/matters-summary` |
| Cases by category | `GET /api/v1/reports/cases-by-category` |
| Cases by advocate | `GET /api/v1/reports/cases-by-advocate` |
| Inactive matters | `GET /api/v1/reports/inactive-matters` |
| Matter history PDF | `GET /api/v1/exports/pdf/matter-history?matter_id=` |

## Hearing reports

| Report | Endpoint |
|--------|----------|
| Upcoming hearings | `GET /api/v1/reports/upcoming-hearings` |
| Overdue preparations | `GET /api/v1/reports/overdue-preparations` |
| Adjournment history | `GET /api/v1/reports/adjournment-history` |
| Daily court diary | `GET /api/v1/hearings/diary` |
| Court diary PDF | `GET /api/v1/exports/pdf/court-diary` |
| Hearing schedule PDF | `GET /api/v1/exports/pdf/hearing-schedule` |

## Task reports

| Report | Endpoint |
|--------|----------|
| Pending tasks | `GET /api/v1/reports/pending-tasks` |
| Overdue tasks | `GET /api/v1/reports/overdue-tasks` |
| Task completion | `GET /api/v1/reports/task-completion` |
| Team workload | `GET /api/v1/team/productivity` |
| Task report PDF | `GET /api/v1/exports/pdf/task-report` |

## Finance reports

Uses `Money` helpers / invoice outstanding fields — never frontend-only math.

| Report | Endpoint |
|--------|----------|
| Fee collections | `GET /api/v1/reports/fee-collections` (+ `/export` CSV) |
| Outstanding payments | `GET /api/v1/reports/outstanding-payments` (+ `/export`) |
| Client-wise billing | `GET /api/v1/reports/client-wise-billing` (+ `/export`) |
| Invoice register | `GET /api/v1/reports/invoice-register` (+ `/export`) |
| Monthly income summary | `GET /api/v1/reports/monthly-income-summary` |
| Matter expenses | `GET /api/v1/reports/matter-expenses` |

## Filters

Common query params: `from` / `to` (or `date_from` / `date_to`), `advocate_id`, `client_id`, `court_id`, `status`.

## Exports

- **CSV** streamed for supported financial registers
- **PDF** via branded DomPDF (`PdfExportService`)
- **XLSX**: not implemented (PhpSpreadsheet not present); CSV is the spreadsheet export path

## Authorization

`reports.view` or (for some finance) `invoices.view`. Chamber isolation via `forChamber` scopes. Juniors without `reports.view` receive 403.
