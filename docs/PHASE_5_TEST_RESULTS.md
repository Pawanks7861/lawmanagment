# Phase 5 Test Results — Advocate Suite

Date: 2026-11-21

## Backend — Laravel Feature / Unit

**Command:** `php artisan test` (PHP 8.3.6)

| Result | Count |
|--------|-------|
| Passed | **38** |
| Failed | **0** |
| Assertions | **146** |

### New / expanded suites in Phase 5

- `TwoFactorTest` — setup/confirm, challenge success/fail, recovery single-use, secrets hidden, chamber require without lockout
- `PdfInvoiceExportTest` — PDF content-type + cross-chamber denied
- `CustomChamberRoleTest` — create/sync permissions; block platform role
- `DocumentMalwareScanTest` — quarantine gates; null scanner never marks clean
- `HttpMalwareScannerTest` (unit)

Prior suites still passing: chamber isolation, portal IDOR, documents, hearings, invoices, payments, tasks, SPA login.

## Frontend

| Check | Result |
|-------|--------|
| `npm run lint` | Pass |
| `tsc` via Next build | Pass (e2e excluded from app `tsconfig`) |
| `npm run build` | **Pass** (includes `/settings/security`, `/settings/roles`, platform, portal) |

## Playwright E2E

**Location:** `resources/frontend/e2e/`  
**Scripts:** `npm run test:e2e`, `npm run test:e2e:smoke`  
**Requires:** Laravel `:8000` + Next `:3000` with seeded demo DB

Specs: auth, two-factor, client-matter, hearing, task, document, invoice, portal, isolation, roles, pdf.

### Latest run (servers up)

| Result | Count |
|--------|-------|
| Passed | **11** |
| Failed | **0** |
| Skipped | **0** |
| Duration | ~44s |

Restart Laravel `:8000` (PHP 8.3.6) and Next `:3000` before `npm run test:e2e` if specs skip for “servers unavailable”.

## Migrations added (Phase 5)

- 2FA recovery codes / lockout columns (additive)
- Malware-related config (no destructive schema rewrite; `scan_status` remains string)

Exact migration filenames: inspect `backend/database/migrations/` for timestamps after 2026-11-21 Phase 5 work.
