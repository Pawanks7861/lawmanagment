# State Machine Test Results — Advocate Suite

**Date:** 2026-11-21  
**PHP:** 8.3.6 (`C:\wamp64\bin\php\php8.3.6\php.exe`)  
**Note:** Results below were executed after the state-machine refactor (not copied from Phase 5).

## Backend — `php artisan test`

| Result | Count |
|--------|-------|
| Passed | **52** |
| Failed | **0** |
| Assertions | **173** |

### StateMachines feature suites

| File | Coverage |
|------|----------|
| `InvoiceTransitionsTest` | Void blocked with payments; finalize only from draft |
| `DocumentScanTransitionsTest` | Illegal scan path rejected |
| `TaskTransitionsTest` | Rejects `todo` alias; completed cannot reopen to pending |
| `HearingTransitionsTest` | Completed hearing cannot reopen |
| `UserStatusAuthTest` | Suspended login denied; inactive blocked on API |
| `MatterTransitionsTest` | open→on_hold; reopen needs reason; illegal jump |
| `FeeAgreementTransitionsTest` | draft→active; terminated terminal |
| `PhysicalFileTransitionsTest` | Double checkout rejected |

## Frontend

| Check | Result |
|-------|--------|
| `npm run build` | **Pass** |

## Playwright E2E (`npm run test:e2e`)

| Result | Count |
|--------|-------|
| Passed | **11** |
| Failed | **0** |
| Skipped | **0** |

Includes auth, client/matter, document upload, hearing, invoice, portal isolation, PDF, roles, task, 2FA login without challenge.
