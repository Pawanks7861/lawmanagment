# Test Results — Advocate Suite

## Backend (PHPUnit / Laravel Feature tests)

**Command:** `php artisan test` with PHP 8.3.6  
**Result:** **21 passed (82 assertions)** — 2026-11-21

| Area | Coverage |
|------|----------|
| Auth SPA login | Session login succeeds |
| Dashboard tenancy | Counts scoped to current chamber |
| Client CRUD | Create/list/update in own chamber |
| Chamber isolation | Chamber A cannot list/view Chamber B clients |
| Client portal IDOR | Portal user cannot open other chamber/unshared matter |
| Matter creation | Links client; writes matter event |
| Hearings | Schedule/reschedule preserves history; chamber isolation |
| Tasks | Assign and reassign |
| Documents | Authorized download; unauthorized denied; portal share gate; invalid MIME rejected |
| Templates | Generate creates draft |
| Invoices | Discount + configurable tax; manual tax override |
| Payments | Allocation updates outstanding |
| Invoice isolation | Cross-chamber invoice access denied |

## Frontend

| Check | Result |
|-------|--------|
| TypeScript / `npm run build` | Pass (Next.js 15 production build) |
| ESLint | Project lint config present |

## End-to-end browser automation

Not yet automated (Playwright/Cypress pending Phase 5 completion). Manual verification paths:

1. Login as Ravi → dashboard KPIs load from API  
2. Create client → open matter → add hearing  
3. Login as client → only shared matter visible  
4. Finalize invoice → allocate payment → outstanding updates  

## Notes

- Use WAMP PHP **8.3.6** for tests; PHP 8.1 fails Laravel 11 platform requirements.
- Demo seeder data is fictional and for development only.
