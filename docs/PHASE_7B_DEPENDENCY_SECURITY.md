# Phase 7B — Dependency Security Triage

**Date:** 2026-11-27  
**Installed:** Laravel Framework **11.57.1**, Symfony Mailer **7.4.24**, Next.js **15.5.29**, PostCSS **8.5.33** (override)

---

## Composer (`laravel/framework` 11.57.1)

`composer audit` reported **5** advisories against `laravel/framework`. Symfony packages: **clean** after Phase 7 patch to 7.4.24.

| Advisory | CVE / ID | Title | Affected ranges (as reported) | Patched versions | Laravel 11.57.1 | Exposure assessment | Mitigation / action |
|----------|----------|-------|-------------------------------|------------------|-----------------|---------------------|---------------------|
| GHSA-5vg9-5847-vvmq | **CVE-2026-48019** | CRLF injection in default `email` rule | Includes `>=11.0.0,<12.0.0` (also 9/10/12/13 ranges) | **≥12.60.0** or **≥13.10.0** | **Affected** | User-supplied emails used for auth, invitations, clients, parties, password reset | **App mitigation (not vendor patch):** `App\Rules\SafeEmail` rejects `\r\n\0` + `FILTER_VALIDATE_EMAIL`; wired into login, forgot/reset password, invitations, client/party requests. Defense-in-depth: `MailSecurityServiceProvider` aborts `MessageSending` if to/cc/bcc/from/reply-to contain control chars. Unit tests: `SafeEmailTest`. |
| GHSA-5vg9-5847-vvmq (duplicate listing) | NO CVE (same GHSA) | CRLF in default email rule | `<12.60.0\|>=13.0.0,<=13.9.0` | 12.60+ / 13.10+ | Flagged | Same as above | Same mitigation |
| GHSA-crmm-hgp2-wgrp | — | Temporary signed URL path confusion | `<12.61.1\|>=13.0.0,<13.12.0` | 12.61.1+ / 13.12+ | Flagged (no 11.x patch) | App uses Sanctum SPA cookies primarily; signed URLs not the SPA auth path. Residual risk if signed download/reset URLs are issued. | Keep signed URL TTLs short; do not rely on path-only validation for authorization. **Requires Laravel 12.61.1+ for vendor fix.** |
| GHSA-jh5r-qr3c-85q8 | CVE-2026-102279 | XSS in Debug Page Information | `<12.69.0\|>=13,<13.30` (composer listing) | 12.69+ / 13.30+ | Flagged | **Low in production** if `APP_DEBUG=false` (enforced by `production:check-config`). Debug page not served when debug off. | Require `APP_DEBUG=false` on staging/pilot. Upgrade for vendor fix. |
| GHSA-63hm-g96r-2m2q | CVE-2026-128083 | Task Output Injection — Concurrency Process | `<12.71.0\|>=13,<13.40` | 12.71+ / 13.40+ | Flagged | Affects Artisan concurrent process output handling; not an unauthenticated HTTP exploit path for this SPA. | Avoid untrusted input in concurrent task definitions; schedule Laravel 12 migration for vendor patch. |

### Framework upgrade recommendation (not executed)

Laravel **11 has no upstream patch** for CVE-2026-48019 or the other listed advisories. A vendor-complete fix requires a **major upgrade**:

| Target | Min security bar | Notes |
|--------|------------------|-------|
| Laravel **12.71+** (prefer latest 12.x) | Covers CRLF (≥12.60), signed URL (≥12.61.1), debug XSS (≥12.69), task injection (≥12.71) | Preferred next LTS-style step from 11 |
| Laravel **13.40+** | Equivalent fixes on 13.x line | Larger jump; evaluate after 12 |

**Approval required before upgrade:** PHP 8.3 compatibility matrix, Sanctum/Spatie/DomPDF/queue package pins, full regression (Laravel + Playwright), staging soak. **Not performed in Phase 7B.**

### Residual Composer risk

- CRLF: **mitigated in-app**; residual until Laravel ≥12.60.  
- Signed URL / task / debug advisories: **accepted residual** for controlled pilot with `APP_DEBUG=false` and SPA auth; tracked for Laravel 12 project.

---

## npm (Next.js 15.5.29 / PostCSS)

### Before remediation

| Advisory | Severity | Package | Notes |
|----------|----------|---------|-------|
| GHSA-qx2v-qp2m-jg93 | High | `postcss` ≤8.5.22 | XSS via unescaped `</style>` in stringify |
| GHSA-6g55-p6wh-862q | High | `postcss` | Arbitrary file read via `sourceMappingURL` |
| GHSA-fxqj-rqcc-2cmp | High | `postcss` | Incomplete fix of above |
| GHSA-r28c-9q8g-f849 | High | `postcss` | Path traversal `.map` disclosure |
| (transitive) | Moderate/High | `next@15.5.29` nested `postcss@8.4.31` | `npm audit fix --force` proposed Next **16.4.6** — **rejected** |

### Remediation

`resources/frontend/package.json` overrides:

```json
"overrides": {
  "postcss": "8.5.33",
  "next": { "postcss": "8.5.33" }
}
```

Clean lockfile reinstall. Result:

```
next@15.5.29
  `-- postcss@8.5.33 deduped
npm audit: found 0 vulnerabilities
```

### Exploitability

PostCSS runs at **build time** (CSS transform), not as a runtime API accepting untrusted CSS from clients in production. Residual risk was primarily supply-chain / build-agent filesystem. Override removes vulnerable nested 8.4.31 without Next 16.

### Residual npm risk

- **None reported** by `npm audit` after override (2026-11-27).  
- Re-audit on every dependency change; do not run `npm audit fix --force`.

---

## Verification commands (evidence)

| Check | Result |
|-------|--------|
| `composer audit` | 5 Laravel advisories (documented) |
| SafeEmail unit tests | Pass |
| `npm ls postcss` | 8.5.33 under next |
| `npm audit` | **0 vulnerabilities** |
