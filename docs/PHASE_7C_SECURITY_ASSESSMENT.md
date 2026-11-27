# Phase 7C — Laravel Security Advisory Assessment

**Date:** 2026-11-27  
**Installed:** `laravel/framework` **11.57.1**  
**Audit command:** `composer audit` (PHP 8.3.6 on PATH)

## Summary

Composer reports **5 advisories** on `laravel/framework`. There is **no Laravel 11.x vendor patch** for these items. Vendor remediation requires **Laravel ≥12.71.0** (covers all four GHSA families below) or equivalent 13.x floors. Application mitigations from Phase 7B remain in place and must not be removed until a patched framework release is verified.

Target for isolated upgrade evaluation: **Laravel 12.74.0** (latest 12.x at audit time; ≥12.71 satisfies all listed floors).

---

## Advisory matrix

### 1. GHSA-5vg9-5847-vvmq / CVE-2026-48019 — CRLF in default `email` rule

| Field | Detail |
|-------|--------|
| Affected | `>=9,<10` \| `>=10,<11` \| `>=11,<12` \| `>=12,<12.60` \| `>=13,<13.10` (and duplicate listing `<12.60` / `13.0–13.9`) |
| Root cause | Default Laravel `email` validation rule did not reject CR/LF/NUL, enabling header injection into outbound mail when untrusted input reaches recipients |
| App exposure | **High surface** historically: login, password reset, invitations, clients, parties. User-controlled emails are validated and may be used in mail/notifications |
| Patched | **≥12.60.0** or **≥13.10.0** |
| Existing mitigations | `App\Rules\SafeEmail` (reject `\r\n\0` + `FILTER_VALIDATE_EMAIL`) wired to auth/invitation/client/party validators; `MailSecurityServiceProvider` aborts `MessageSending` if to/cc/bcc/from/reply-to contain control chars; unit tests `SafeEmailTest` |
| Additional controls | Keep mitigations after upgrade as defense-in-depth until regression proves framework rule is sufficient; prefer not routing raw request email into `Bcc`/`Reply-To` without re-validation |

**Mitigation effectiveness:** Adequate for controlled staging/pilot on Laravel 11; **not a substitute** for vendor patch on the default rule for any code path still using `'email'`.

### 2. GHSA-crmm-hgp2-wgrp — Temporary signed URL path confusion

| Field | Detail |
|-------|--------|
| Affected | `<12.61.1` \| `>=13.0.0,<13.12.0` |
| Root cause | Temporary signed URL validation could be confused by path handling, potentially weakening signed-route integrity |
| App exposure | **Low–moderate**. Primary SPA auth is Sanctum cookies, not signed URL sessions. Residual if password-reset / signed download routes rely solely on signature without authorization checks |
| Patched | **≥12.61.1** or **≥13.12.0** |
| Existing mitigations | Authorization policies on document/PDF downloads; short-lived tokens where used |
| Additional controls | After upgrade, re-test any `URL::temporarySignedRoute` / `hasValidSignature` flows; never authorize solely on signature for cross-chamber resources |

### 3. GHSA-jh5r-qr3c-85q8 / CVE-2026-102279 — XSS in debug page information

| Field | Detail |
|-------|--------|
| Affected | `<12.69.0` \| `>=13.0.0,<13.30.0` (composer listing) |
| Root cause | Debug exception page could reflect content allowing XSS when debug UI is shown |
| App exposure | **Low in staging/pilot** if `APP_DEBUG=false` (enforced by `production:check-config`). **High** if debug left on |
| Patched | **≥12.69.0** or **≥13.30.0** |
| Existing mitigations | Production/staging require `APP_DEBUG=false` |
| Additional controls | Never enable debug on shared staging with real-ish data; upgrade for vendor fix |

### 4. GHSA-63hm-g96r-2m2q / CVE-2026-128083 — Task output injection (Concurrency process)

| Field | Detail |
|-------|--------|
| Affected | `<12.71.0` \| `>=13.0.0,<13.40.0` |
| Root cause | Concurrent task process output handling could allow injection under attacker-influenced task configuration |
| App exposure | **Low** for this SPA: no evidence of untrusted user input driving `Concurrency::run` / concurrent Artisan task output paths. Still flagged by audit for 11.x via open upper-bound ranges |
| Patched | **≥12.71.0** or **≥13.40.0** |
| Existing mitigations | Avoid untrusted input in concurrent process definitions |
| Additional controls | Upgrade to ≥12.71; do not expose concurrency runners to chamber users |

---

## SafeEmail / MailSecurityServiceProvider review

| Control | Keep? | Notes |
|---------|-------|-------|
| `SafeEmail` | **Yes** until L12 ≥12.60 verified; recommend keep afterward as defense-in-depth on critical auth/invite paths | Application mitigation, clearly labeled |
| `MailSecurityServiceProvider` | **Yes** — defense-in-depth on outbound MIME addresses | Does not replace framework validation |
| Remove on upgrade? | **Only after** composer audit clean **and** regression proves default `email` rejects CRLF; prefer keep listener |

---

## Decision for Phase 7C

| Option | Verdict |
|--------|---------|
| Stay on Laravel 11 + mitigations | Acceptable for **CONDITIONAL staging** only; residual vendor advisories remain |
| Upgrade to Laravel **12.71+** (eval **12.74**) | Required for **vendor-clean** `composer audit` on these GHSAs |
| Jump to Laravel 13 | Larger change; not required if 12.74 satisfies audit |

**Phase 7C action:** Evaluate upgrade on isolated branch `phase-7c/laravel-12-upgrade`. Do not merge without explicit approval.
