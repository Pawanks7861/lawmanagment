# Module Workflows — Advocate Suite

## Journey A — New client to active court case

1. Advocate logs in (Sanctum session).
2. Creates client (`POST /clients`) — duplicate hints returned in `meta`.
3. Runs conflict check (`GET /conflict-check?q=`) — **possible matches only**; no automatic legal clearance.
4. Creates matter linked to client (`POST /matters`) — timeline event written.
5. Adds parties / assignments.
6. Creates court case (`POST /court-cases`) — CNR optional; composite duplicate warnings possible.
7. Uploads documents (`POST /documents`).
8. Schedules hearing (`POST /hearings`).
9. Creates preparation tasks (`POST /tasks`).
10. Appears on dashboard KPIs, calendar, and upcoming hearings.

## Journey B — Daily hearing workflow (Phase 6B)

1. Open **My Legal Day** (`GET /my-legal-day` or `/my-legal-day` UI).
2. Select today's or tomorrow's hearing → **Prepare Hearing** tab.
3. Load checklist from template; assign items; create linked tasks; link clean documents; write manual case brief.
4. Confirm Ready only after required items + advocate confirmation (`POST .../preparation/confirm-ready`).
5. After court: Record Outcome (`POST /hearings/{id}/complete`) via `HearingService`.
6. Confirm next date explicitly when creating the next hearing record.
7. Optional follow-up tasks / fee / expense (no auto-invoice).
8. Optional client update **draft** → approve before portal visibility.
9. History preserved on reschedule/complete (no silent overwrite); prep checklist history retained.

See `docs/HEARING_PREPARATION_WORKFLOW.md` and `docs/HEARING_READINESS_RULES.md`.

## Journey C — Client communication

1. Invite client (`POST /invitations`) with matter IDs.
2. Client activates and logs in → redirected to portal.
3. Client views shared matter and approved updates only.
4. Client uploads requested document via portal.
5. Advocate notified; reviews document.
6. Unshared internal drafts remain hidden.

## Journey D — Billing

1. Create fee agreement.
2. Record fee entry and/or invoice line items.
3. Finalize invoice (tax from chamber settings — not assumed GST for all).
4. Record payment and allocate.
5. Outstanding recalculated with decimal-safe math.
6. Reports / dashboard fees summary update.

**Disclaimer:** Fee tracking is practice management tooling, not certified trust accounting.

## Journey E — Chamber collaboration

1. Owner invites junior and assigns permissions/role.
2. Assigns matter.
3. Junior uploads draft document version.
4. Senior reviews; approved/shared artifacts become available to permitted users.
5. Activity/audit records retained.

## Cause lists

Manual entry and authorized file import only. Sources labeled manual / imported / API; verification timestamps and verified flags. **No unauthorized scraping or CAPTCHA bypass.**

### Import commit workflow

1. Upload CSV/TXT (`POST /cause-lists/import`) — validated, parsed, column-mapped.
2. Preview shows duplicates, auto-matched court cases, unmatched rows; **nothing is persisted**.
3. Authorized user may supply `manual_matches` (row → court_case_id).
4. Confirm (`POST /cause-lists/import-commit`) with the preview `import_key` and entries.
5. Commit runs in a DB transaction; same `import_key` retry returns the existing cause list (idempotent).
6. Imported entries appear under Cause Lists with import source metadata; cases remain unverified until reviewed.

## Client details — Documents & Fees

1. **Documents tab:** lists documents for the client’s matters (`client_id` filter); matter filter; upload drawer; download gated by scan/quarantine status.
2. **Fees tab:** lists invoices for the client; totals for billed / paid / outstanding from invoice amounts; links to create invoice (`?client_id=`) and record payment via existing Fees & Accounts workflows (no duplicate billing math).

## Court case parties

On case detail, authorized users add multiple petitioners/respondents/applicants/accused/complainants/other sides and opposing advocates. Rows store side, advocate name, notes and link to chamber `parties` (create-or-reuse by name) without duplicating entity records unnecessarily. Matter-level parties remain available on the matter Parties tab.

## Document templates

Placeholders such as `{{client_name}}`, `{{matter_number}}`, etc. populate from authorized matter data. Generated documents stay **draft** until reviewed. Templates are not legally sufficient for every Indian court or case type.

UI path: Documents → Templates → Generate Draft → `/documents/generated/{id}` (edit/save/PDF). Drafts also appear under Documents → Generated Drafts and the matter Documents tab.

## Court Cases (UI)

1. Matters → Court Cases lists chamber litigation with search/filters (not a Coming Soon page).
2. Add Court Case selects an **existing matter** (matter ≠ case; one matter may hold suit/appeal/IA).
3. Case detail supports edit status/title, add hearing, open matter/documents/tasks.
4. Matter detail → Court Cases tab lists linked proceedings; Parties / Orders / Team / Timeline use live APIs.

## Hearing reminders

Scheduled via Laravel Scheduler (`routes/console.php`): tomorrow (09:00), today (07:30), preparation window (10:00 Asia/Kolkata). Job `SendUpcomingHearingReminders` (queueable, 3 tries + backoff) notifies assigned advocates in-app with cache dedupe keyed by hearing + window + scheduled timestamp. Reschedule clears prior dedupe keys so a new reminder can fire. Per-user `notification_preferences.hearing_reminders` (default true) skips dispatch when false. Email channel is added only when SMTP is configured, mailer is not `log`/`array`, and `hearing_reminders_email` is opted in — **do not claim live email delivery until verified**. Artisan: `php artisan hearings:send-reminders {window}`. Deployer must run `schedule:run` and a queue worker.

## Platform administration

Platform admins manage chamber **registry** metadata and account `is_active` status (audited). They do **not** browse confidential matter documents, client files, or financial ledgers. No invented subscription gateway; entitlement/billing productization remains out of scope until business rules exist.

## Court data integration (Phase 6A)

1. Settings → Court Integrations — configure Manual / File import / Mock / Authorized external.
2. Test Connection (mock/manual succeed locally; external requires allowlisted HTTPS host + credentials).
3. Court Case → Court Updates — search, confirm link, Check Court Updates.
4. Review proposals (accept/reject). Accepted hearing dates go through `HearingService` (history + reminder invalidation).
5. Cause-list CSV import remains the file path (`import_key` unchanged).
6. Provider updates are **not** official court confirmation until reviewed.

See `docs/COURT_SYNC_WORKFLOW.md`.

## AI Legal Assistant (Phase 6C)

1. Chamber owner enables AI in Settings → AI Configuration (disabled by default).
2. Mock for QA, or OpenAI-compatible credentials for live drafts.
3. Assistant / Research / Drafting / order summary / document analysis / hearing brief produce **reviewable drafts** only.
4. Research limited to chamber-registered sources (no bundled national case-law DB).
5. Suggested hearing tasks require explicit confirm; deadlines stay unverified.
6. Existing modules work with AI disabled.

See `docs/AI_PROVIDER_ARCHITECTURE.md`, `docs/AI_SECURITY_AND_PRIVACY.md`.

## Practice analytics, diary & mobile (Phase 6D)

1. Chamber dashboard loads `GET /dashboard/analytics` aggregates (clickable cards → filtered lists).
2. Reports hub (`/reports`) opens case/hearing/task/finance operational reports with CSV/PDF exports.
3. **Hearings → Daily Court Diary** (`/hearings/diary`) for court-day list/card views + PDF.
4. Mobile bottom nav: Today → Cases → Hearings → Tasks → More; My Legal Day cards for prepare/outcome.
5. Team workload (`/team/workload`) shows factual assignments; reassign via existing `POST /tasks/{id}/reassign`.
6. PWA installable shell only — sensitive data stays online (see `docs/PWA_SECURITY.md`).

See `docs/ADVANCED_REPORTING.md`, `docs/MOBILE_ADVOCATE_WORKFLOWS.md`.
