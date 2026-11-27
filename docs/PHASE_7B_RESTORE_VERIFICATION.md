# Phase 7B — Isolated Backup & Restore Verification

**Date:** 2026-11-27  
**Environment:** Local authorized MySQL (WAMP) — **not** production overwrite  
**Source DB:** `advocate_suite`  
**Isolated restore DB:** `advocate_suite_restore_7b`  
**Result:** **PASS**

---

## 1. Database backup

| Step | Evidence |
|------|----------|
| Command | `php artisan backup:database --encrypt --keep=5` |
| Artifact | `storage/app/backups/database/advocate_suite_20261127_152620.sql.enc` (303,136 bytes) |
| Encryption | AES-256-CBC + PBKDF2 via OpenSSL; passphrase = `sha256(APP_KEY)` |
| OpenSSL note | Windows PATH lacked `openssl`; command now resolves Git/`wamp` OpenSSL fallbacks |

Unencrypted intermediate dump also existed for prior Phase 7 work; encrypted artifact used for this drill.

## 2. Private-file backup

| Step | Evidence |
|------|----------|
| Command | `php artisan backup:files --keep=5` |
| Artifact | `storage/app/backups/files/private_files_20261127_152456.zip` |
| Files archived | **17** |

## 3. Decrypt (APP_KEY recovery procedure)

1. Bootstrap Laravel and compute `hash('sha256', config('app.key'))`.  
2. `openssl enc -d -aes-256-cbc -pbkdf2 -in <.sql.enc> -out <.sql> -pass pass:<derived>`.  
3. **Recovery requirement:** APP_KEY (or escrowed key material) **must** be available offline; without it encrypted dumps are unrecoverable.  
4. Decrypted size: **303,104** bytes (matches pre-encrypt dump).

## 4. Isolated MySQL restore

```text
DROP DATABASE IF EXISTS advocate_suite_restore_7b;
CREATE DATABASE advocate_suite_restore_7b ...;
mysql advocate_suite_restore_7b < advocate_suite_restore.sql
```

- **Never** restored over `advocate_suite`.  
- Post-check: `advocate_suite` still present with **84** tables.

## 5. Private files restore

- Extracted zip into `storage/app/backups/restore_7b/private_restored/` (separate from live `storage/app/private`).  
- Restored file count: **17**.  
- Sample document paths from DB (`chambers/1/documents/...`) present under restored `private/` tree.

## 6. Table / relationship verification

| Metric | Source `advocate_suite` | Restore `advocate_suite_restore_7b` |
|--------|-------------------------|--------------------------------------|
| Base tables | **84** | **84** |
| chambers | 1 | 1 |
| clients | 33 | 33 |
| matters | 22 | 22 |
| court_cases | 6 | 6 |
| hearings | 40 | 40 |
| invoices | 18 | 18 |
| payments | 1 | 1 |
| documents | 17 | 17 |
| users | 4 | 4 |
| orphan hearings (missing court_case) | 0 | 0 |
| orphan invoices (missing matter) | 0 | 0 |

Hearing ↔ court case spot sample: hearing ids 1–5 link to case numbers `OS-1200/2025` … `OS-1204/2025`.

## 7. Invoice / payment integrity

| Invoice | Status | Total | amount_paid | allocation sum |
|---------|--------|-------|-------------|----------------|
| INV-2026-0001 | partially_paid | 110330.00 | 50000.00 | **50000.00** (match) |

## 8. Documents

Sample restored rows include `demo-1.pdf` … and E2E uploads with `scan_status` preserved (`clean` / `pending`).

## 9. Duration & errors

| Item | Value |
|------|-------|
| Recovery duration | **~6.1 seconds** (decrypt + create DB + import + file extract + checks) |
| Errors | Initial PATH miss for `mysql`/`openssl` (resolved with absolute binaries). Column-name typos in first spot queries only — not restore failures. |
| Evidence dir | `backend/storage/app/backups/restore_7b/` (`duration.txt`, `restore_counts.txt`, `source_counts.txt`, `payment_integrity.txt`, etc.) |

## 10. Residual notes

- Drill used **local** demo/seed-like data, not confidential client production data.  
- Off-site / object-storage backup copy still required on real staging/production hosts.  
- Schedule encrypted backups on the target host once available (`Schedule::command('backup:database --encrypt ...')`).
