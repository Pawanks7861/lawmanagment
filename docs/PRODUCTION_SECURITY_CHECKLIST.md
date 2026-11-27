# Production Security Checklist

Status legend: **Pass** / **Fail** / **Blocked** / **N/A**

| Item | Status | Notes |
|------|--------|-------|
| Sanctum SPA + CSRF | Pass | Do not disable CSRF |
| Password hashing (bcrypt) | Pass | |
| Login rate limiting | Pass | Existing |
| TOTP 2FA + recovery | Pass | Existing |
| Suspended user blocked | Pass | Middleware + tests |
| Session logout invalidation | Pass | LogoutController |
| Secure cookies (prod) | Blocked | Requires HTTPS target host validation |
| Chamber isolation | Pass | Feature tests expanded Phase 7 |
| Platform admin boundary | Pass | Existing |
| Quarantine download gates | Pass | |
| Security headers middleware | Pass | Phase 7 |
| Court mock off in production | Pass | Config default + check command |
| AI mock off in production | Pass | Provider manager + settings API |
| Symfony 7.4.24 patches | Pass | Applied 2026-11-27 |
| Laravel 11 CRLF advisory | Blocked | No 11.x patch in advisory; Laravel 12 = major |
| npm/postcss via Next 15 | Blocked | Force fix wants Next 16 — deferred |
| Composer audit residual | Fail/Blocked | Remaining Laravel 11 advisories documented |
| PWA no API cache | Pass | SW v2 offline.html only |
| Malware scanner live | Blocked | External gateway pending |
| SMTP inbox proof | Blocked | Credentials pending |
| Backup + restore proof | Conditional | File backup verified; DB restore needs staging host |
| DPDP certification | N/A | Legal review required |
