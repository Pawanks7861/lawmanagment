# Mobile Advocate Workflows (Phase 6D)

Same Next.js app and Laravel Sanctum backend — no native shell.

## Navigation

- Compact sticky header with search sheet trigger on phones
- Collapsible legal-office sidebar (sheet)
- Bottom quick nav: **Today · Cases · Hearings · Tasks · More**
- Profile remains pinned at the bottom of the desktop sidebar

## My Legal Day (mobile home)

Route: `/my-legal-day`

Shows today’s hearings as touch cards (desktop keeps the table), preparation status, court updates requiring review, and quick actions into existing create flows.

## Daily Court Diary

Route: `/hearings/diary`

Date filter, list/card views, prepare/outcome deep links, print stylesheet, PDF export. Item numbers and times appear only when stored — never invented.

## Hearing details

Reuse `/hearings/[id]` preparation and outcome tabs. Mobile cards link directly into those workspaces.

## Quick actions

Dashboard + My Legal Day link to existing pages:

Add Client, Create Matter, Add Court Case, Schedule Hearing, Record Outcome (diary), Create Task, Upload Document, Generate Draft, Create Invoice, Record Payment.

## Responsive targets

Verified layouts: 360px, 390px, 768px, 1366px. Wide tables have card alternatives on small screens; main content uses `overflow-x-hidden` with intentional table scroll regions where needed.
