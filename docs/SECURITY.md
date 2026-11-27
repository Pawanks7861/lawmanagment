# Security — Advocate Suite (Phase 5)

## Controls implemented

| Control | Status |
|---------|--------|
| Password hashing (bcrypt) | Yes |
| Rate-limited login | Yes |
| Sanctum SPA cookies + CSRF | Yes |
| No auth tokens in localStorage | Yes |
| TOTP 2FA + recovery codes (encrypted/hashed) | Yes |
| Chamber policy `require_two_factor` | Yes (warn/enroll; no demo lockout) |
| Spatie permissions + policies | Yes |
| Chamber tenant isolation | Yes (Feature tests) |
| Matter-level access helpers | Yes |
| Client portal IDOR → 404 | Yes |
| Private document storage | Yes |
| Malware scan statuses + quarantine download gates | Yes (external scanner optional) |
| PDF export authorization + audit log | Yes |
| Custom roles cannot grant platform admin | Yes |
| Decimal-safe money | Yes |
| `APP_DEBUG` must be false in production | Documented |

## Findings addressed in Phase 5

1. **2FA incomplete** → Full enroll/challenge/recovery implemented; secrets never in `/me` JSON.
2. **PDF 501 stub** → Replaced with authorized DomPDF downloads.
3. **Role escalation risk** → Role API blocks `platform_super_admin` assignment; custom roles prefixed `c{chamberId}.`.
4. **Unscanned files marked usable** → Null scanner never sets `clean`; download gated when policy requires clean scan.
5. **Sensitive export trail** → PDF exports write audit/activity logs.

## State-machine security (post-refactor)

| Control | Status |
|---------|--------|
| Illegal lifecycle transitions → HTTP **409** | Yes |
| Suspended/inactive users blocked at login + `user.active` middleware | Yes |
| Invoice paid status only via payment allocation refresh | Yes |
| Document scan transitions + quarantine access gates | Yes |
| Transition audit rows in `audit_logs` (no secrets) | Yes |
| SoftDeletes ≠ business “closed” | Documented / enforced for matters |

## Platform administration boundary

| Control | Status |
|---------|--------|
| `platform.admin` middleware (`is_platform_admin`) | Yes |
| Chamber registry list/show only (counts, contact, status) | Yes |
| Audited chamber `is_active` toggle (`platform.chamber.status`) | Yes |
| No matter documents / client PII dumps / financial ledgers on platform routes | Yes |
| Chamber users blocked from `/platform/*` | Yes (feature-tested) |

## Hearing reminder security notes

- In-app notifications are primary; SMTP mail only when mailer is configured and user opts into `hearing_reminders_email`.
- Prefer `notification_preferences.hearing_reminders` before dispatch.
- Reminder dedupe keys include hearing id + advocate + scheduled timestamp; reschedule/complete invalidates prior keys (including `prep-not-ready`).
- Do not claim verified email delivery without a live SMTP proof.

## Hearing preparation (Phase 6B)

- Preparation Ready is backend-gated (required checklist + `hearings.update`); UI progress is not authorization.
- Infected/quarantined documents cannot be linked into preparation.
- Internal case briefs / prep notes are chamber APIs only — client portal never receives them automatically.
- Client update drafts from hearings start `visible_to_client=false` / `draft`; publish requires existing Client Updates approval.
- Chamber + matter access still enforced via Hearing policies; no client role access to prep checklists.

## Residual risks / deployer actions

- Configure HTTPS, secure cookies, and restricted DB user in production.
- Wire `MALWARE_SCANNER_*` to a real HTTP AV gateway before enabling `require_clean_scan` chamber-wide.
- Run `composer audit` / `npm audit` regularly (known advisories may appear in transitive deps).
- Queue workers required for async scan jobs and queued notifications (`QUEUE_CONNECTION=database` or redis); run `schedule:run` for hearing reminders.
- Review DPDP applicability with counsel — not certified here.
- Production `npm run build` must use webpack (`next build`); Turbopack production builds have produced incomplete route manifests in this stack.

## AI (Phase 6C)

- Optional chamber opt-in; clients cannot access internal AI conversations.
- Provider secrets encrypted; never returned to the browser.
- Quarantined documents blocked from AI extraction.
- AI cannot auto-approve drafts, share to portal, or create tasks without confirmation.
- See `docs/AI_SECURITY_AND_PRIVACY.md`.

## Mobile / PWA (Phase 6D / 7)

- Same Sanctum session as desktop; no separate mobile auth store.
- Service worker (`shell-v2`) caches public `/offline.html`, manifest, icons only — never `/api`, documents, or exports.
- Navigation offline fallback is the public offline page (not authenticated `/`).
- No offline confidential notes DB; offline banner states actions stay online-only.
- Search recent-items list is sessionStorage of previously opened **authorized** results only.
- Report/PDF exports re-check permissions server-side; juniors without `reports.view` are denied.
- See `docs/PWA_SECURITY.md`.

## Production hardening (Phase 7)

- `SecurityHeaders` middleware (nosniff, frame, referrer, HSTS when HTTPS/production).
- Court mock defaults **off** when `APP_ENV=production`.
- AI mock provider rejected in production unless `AI_ALLOW_MOCK_IN_PRODUCTION=true`.
- `production:check-config`, `backup:*`, `mail:test` Artisan commands.
- Symfony http-kernel/mailer/routing patched to **7.4.24** (2026-11-27).
- **Phase 7B:** `App\Rules\SafeEmail` + `MailSecurityServiceProvider` mitigate **CVE-2026-48019** / GHSA-5vg9-5847-vvmq (CRLF in default email rule). Retained as defense-in-depth after Laravel 12 evaluation.
- **Phase 7B:** npm `overrides` pin `postcss@8.5.33` under Next 15.5.29 — `npm audit` **0** vulnerabilities (no Next 16 force upgrade).
- **Phase 7C:** Isolated branch `phase-7c/laravel-12-upgrade` upgrades to Laravel **12.74.0** — `composer audit` **clean**. Not merged to `main` without approval. `main` remains Laravel 11.57.1 with residual advisories + app mitigations.
- Ops health (`/api/v1/ops/health`) returns operational metrics only — no matter/client/financial payloads.
- See `docs/PHASE_7C_SECURITY_ASSESSMENT.md`, `docs/PHASE_7B_DEPENDENCY_SECURITY.md`, `docs/PHASE_7_READINESS_AUDIT.md`, `docs/PRODUCTION_SECURITY_CHECKLIST.md`.

## Explicit non-claims

Not legal advice; not trust-accounting certification; not DPDP certification; conflict search ≠ legal clearance; templates ≠ court-universal pleadings; AI output ≠ court-ready filing; operational reports ≠ statutory accounts; PWA ≠ offline case vault; Phase 7 templates ≠ live production launch.
