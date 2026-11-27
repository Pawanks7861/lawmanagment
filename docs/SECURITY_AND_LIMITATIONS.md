# Security & Limitations — Advocate Suite

## Implemented controls

- Password hashing (bcrypt), rate-limited login
- Sanctum SPA cookies + CSRF (no long-lived tokens in `localStorage`)
- Spatie roles/permissions + Laravel policies
- Chamber tenant isolation (middleware, scopes, tests)
- Matter-level access helpers for confidential matters
- Client portal IDOR-resistant queries (404 when unauthorized)
- Private document storage with authorized download streaming
- Form Requests / validation; Eloquent query binding (SQL injection resistance)
- Soft archive for clients/matters/documents; invoice void with reason
- Audit/activity logging hooks for key financial and matter events
- Configurable tax — GST not assumed for every advocate
- Decimal-safe money calculations (BCMath)

## Operational requirements (deployer responsibility)

- HTTPS in production
- Restricted DB privileges
- Secrets only in environment / secret manager (never Git)
- Backups and tested restores
- Dependency vulnerability monitoring (`composer audit`, `npm audit`)
- Queue workers and scheduler running for reminders

## Privacy (India)

Review applicability of the Digital Personal Data Protection Act and Rules as they commence. The product provides access controls, retention configuration hooks, and export/deletion workflows subject to **lawful retention** for legal/financial records.  
**This is not a claim of DPDP certification or complete regulatory compliance** without independent legal review.

## Explicit non-claims

- Not legal advice
- Not certified trust accounting
- Not a guarantee of conflict absence from string search
- Document templates are not court-universal
- No unauthorized court website scraping or CAPTCHA bypass
- External SMS/WhatsApp/email delivery only when providers are configured and verified
- AI features (future) require human review; no automatic filing

## Known gaps

See [IMPLEMENTATION_STATUS.md](IMPLEMENTATION_STATUS.md) for Phase 5/6 items (full 2FA UX, PDF exports, malware scanner wiring, richer platform-admin UI, browser E2E suite).
