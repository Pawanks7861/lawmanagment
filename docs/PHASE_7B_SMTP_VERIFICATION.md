# Phase 7B — SMTP Delivery Verification

**Date:** 2026-11-27  
**Status:** **BLOCKED** — no authorized staging SMTP credentials or test inbox available

## Requirements vs result

| # | Requirement | Status |
|---|-------------|--------|
| 1 | SMTP connectivity | **BLOCKED** |
| 2 | Send test email (`mail:test`) | **BLOCKED** |
| 3 | Provider acceptance | **BLOCKED** |
| 4 | Receipt in real inbox | **BLOCKED** — job completion alone is insufficient |
| 5 | Queued notification sending | Code exists; inbox proof **BLOCKED** |
| 6 | Failure / retry | **BLOCKED** on live mailer |
| 7 | Duplicate prevention | Covered in Laravel hearing-reminder tests (dedupe keys); SMTP path unproven |
| 8 | Notification preferences | Implemented in app; live email path **BLOCKED** |
| 9 | Hearing reminder email | In-app path tested; email inbox **BLOCKED** |
| 10 | No unnecessary confidential content in mail | Design/docs; live content review **BLOCKED** |

## Safe operating alternative (for controlled pilot consideration)

- Prefer **in-app notifications** for hearing/deadline reminders.  
- Keep `MAIL_MAILER=log` or disabled until SMTP is verified.  
- Do **not** claim email delivery based on queued job success alone.  
- When SMTP is provisioned: run `php artisan mail:test`, confirm inbox, then enable preference-gated reminder emails.

## Next actions when credentials exist

1. Configure staging SMTP via host secrets (not git).  
2. `php artisan mail:test --to=<approved-inbox>`.  
3. Capture provider response + inbox screenshot/message-id.  
4. Queue a hearing reminder with email preference on; confirm single delivery.  
5. Force a bad recipient / disconnect test; confirm retry/`failed_jobs` behavior.  
6. Update this document to **PASS** with evidence.
