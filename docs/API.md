# API Reference — Advocate Suite

Base URL (local): `http://localhost:8000/api/v1`  
Auth: Sanctum SPA session cookies + CSRF (`GET /sanctum/csrf-cookie` first).  
Typical JSON: `{ "data": ..., "meta": ... }`

## Health

| Method | Path | Auth |
|--------|------|------|
| GET | `/health` | Public |

## Auth

| Method | Path | Notes |
|--------|------|-------|
| POST | `/auth/login` | Rate limited |
| POST | `/auth/logout` | Sanctum |
| GET | `/auth/me` | User, roles, permissions, chamber |
| POST | `/auth/forgot-password` | |
| POST | `/auth/reset-password` | |

## Chamber application (middleware: `auth:sanctum`, `chamber`)

### Core
- `GET /health` — public liveness (no secrets)
- `GET /ops/health` — authenticated operational metrics (owners/settings.manage; no matter content)
- `GET /dashboard`
- `GET /dashboard/analytics` — practice aggregates (matters, court ops, team, finance via Money)
- `GET /search?q=`
- `GET /conflict-check?q=`
- Clients: `GET/POST /clients`, `GET/PATCH /clients/{id}`, `POST /clients/{id}/archive`
- Matters: `GET/POST /matters`, `GET/PATCH /matters/{id}`, `POST /matters/{id}/archive`
- Matter assignments & notes under `/matters/{id}/assignments`, `/notes`
- Court cases: `/court-cases` (filters: `search`, `matter_id`, `court_id`, `client_id`, `status`, `case_type`, `assigned_advocate_id`, `state`, `city`, `next_hearing_from`/`to`)
- Court case parties: `GET/POST /court-cases/{court_case}/parties`, `PATCH/DELETE /court-cases/{court_case}/parties/{party}` (CourtCaseParty row; may create/reuse chamber `parties`)
- Court case integrations: `GET/POST /court-cases/{id}/external-links`, `POST .../external-search`, `DELETE .../external-links/{link}`, `POST .../sync`, `GET .../sync-proposals`, `POST .../sync-proposals/{id}/accept|reject`, `GET .../sync-runs`
- Integrations: `GET /integrations/catalog`, `GET/POST /integrations`, `GET/PATCH /integrations/{id}`, `POST .../test|enable|disable`, `GET .../logs`
- Dashboard: `GET /dashboard/court-updates`
- Courts: `GET/POST /courts`
- Parties: `GET/POST /parties`
- Matter categories: `GET/POST /matter-categories`

### AI Legal Assistant (Phase 6C — optional)
- `GET/PATCH /ai/settings`, `POST /ai/settings/test` — credentials never returned
- `GET /ai/usage`
- Conversations: `/ai/conversations`, `.../{id}/ask`
- `POST /ai/court-orders/{id}/summarize`, `POST /ai/documents/{id}/analyze`, `POST /ai/drafts`
- Research: `GET/POST /ai/research/sources`, `POST /ai/research`
- Hearing AI: `POST /ai/hearings/{id}/brief|checklist-suggestions|confirm-task`

### Hearings & calendar
- `/hearings`, `/hearings/{id}/complete` (outcome, optional follow-ups/fee/expense, next hearing only with `confirm_next_hearing_date`)
- `GET /hearings/diary?date=&court_id=&advocate_id=` — Daily Court Diary (paginated)
- `GET /calendar/hearings?from=&to=`
- `GET /my-legal-day` — daily advocate workspace aggregate
- Hearing preparation: `GET /hearings/{id}/preparation`, `POST .../instantiate`, `POST/PATCH .../items`, `POST .../confirm-ready`, `POST .../reopen`, `POST .../documents`, `PATCH .../brief`, `POST .../client-update-draft`
- `GET /hearing-preparation-templates`
- Prep reports: `/reports/hearing-preparation-daily`, `/reports/hearing-preparation-workload`, `/reports/hearing-preparation/{hearing}`
- Cause lists: `/cause-lists`, daily-board, entries
- Cause list import: `POST /cause-lists/import` (or `/import-preview`) — parse + preview only (`meta.committed=false`); `POST /cause-lists/import-commit` — transactional persist by `import_key` (idempotent retry returns existing list)

### Tasks & deadlines
- `/tasks`, my-tasks, overdue, due-today, reassign, status, checklists, comments
- `/legal-deadlines`

### Documents
- `/documents` (+ versions, download, preview, archive, shares; filters include `matter_id`, `client_id` via matter)
- `/document-templates` (+ preview, generate with `court_case_id` / `idempotency_key`)
- `/generated-documents` (index/show/update draft body or status)
- `/court-orders`, `/physical-files`

### Finance
- `/fee-agreements`, `/fee-entries`, `/matter-expenses`, `/financial-adjustments`
- `/invoices` (+ finalize, void)
- `/payments` (+ allocate)

### Reports
- `/reports/matters-summary`, `cases-by-category`, `cases-by-advocate`, `upcoming-hearings`, `overdue-preparations`, `task-completion`, `fee-collections`, `outstanding-payments`, `client-wise-billing`, `matter-expenses`, `chamber-workload`
- Phase 6D: `inactive-matters`, `pending-tasks`, `overdue-tasks`, `adjournment-history`, `invoice-register`, `monthly-income-summary`
- CSV exports under matching `*/export` paths (incl. `invoice-register/export`)
- PDF exports under `/exports/pdf/*` (invoice, payment-receipt, matter-history, court-diary, generated-document, etc.)
- Legacy alias: `GET /reports/export/pdf`

### Team & notifications
- `GET /team/members`
- `GET /team/productivity` — factual workload metrics (chamber or self scope)
- `/invitations`
- `/notifications` (+ unread-count, mark read)

### Client updates & messages (chamber side)
- `/client-updates` (+ approve)
- `/client-messages`

## Client portal (`auth:sanctum`, `chamber`, `client.portal`)

| Path | Purpose |
|------|---------|
| `/portal/dashboard` | Portal home |
| `/portal/matters` | Shared matters only |
| `/portal/hearings` | Approved hearing updates |
| `/portal/documents` | Shared docs + upload requested |
| `/portal/messages` | Matter-scoped messages |
| `/portal/invoices` | Client invoices |
| `/portal/updates` | Approved updates |
| `/portal/profile` | Limited profile |

## Platform admin (`platform.admin`)

| Path | Purpose |
|------|---------|
| `/platform/dashboard` | Chamber/user counts |
| `/platform/chambers` | Chamber registry list (no matter documents / ledgers) |
| `GET /platform/chambers/{chamber}` | Registry detail; `meta.scope=platform_registry_only` |
| `PATCH /platform/chambers/{chamber}/status` | `{ is_active, reason? }` — audited (`platform.chamber.status`); no confidential matter access |

Platform routes remain isolated from chamber legal records.

## Errors

| Code | Meaning |
|------|---------|
| `401` | Unauthenticated |
| `403` | Forbidden (policy) |
| `404` | Missing or out-of-tenant / portal IDOR resistance |
| `409` | Illegal lifecycle transition (`InvalidStateTransitionException`) — body includes `current`, `target`, `allowed_next` when safe |
| `422` | Validation errors |

## Lifecycle resources

Invoice, hearing, task, and document resources may include `available_actions` (e.g. `finalize`, `void`, `complete`, `cancel`, `rescan`) based on current state + authorization. The frontend may hide buttons using this list; the **backend always re-enforces** transitions.

Status values are canonical backend strings (e.g. task `pending` / `completed` — not `todo` / `done`).
