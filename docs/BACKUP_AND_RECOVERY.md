# Backup and Recovery

## Commands

```bash
php artisan backup:database --encrypt --keep=14
php artisan backup:files --keep=14
php artisan backup:verify storage/app/backups/files/private_files_YYYYMMDD_HHMMSS.zip
```

- Backups write under `storage/app/backups/` (gitignored).
- Refuses public web paths.
- Database dumps require `mysqldump` on PATH (or WAMP mysql bin).
- `--encrypt` uses openssl AES-256-CBC with a key derived from `APP_KEY` (protect APP_KEY separately).

## Schedule

In `production` and `staging` environments:

- 01:15 IST — `backup:database --encrypt`
- 01:45 IST — `backup:files`

Requires working cron: `* * * * * php artisan schedule:run`.

## Retention & storage

- Default keep last 14 artifacts per type.
- Copy encrypted dumps off-box (object storage / immutable backup target).
- Never store backups in `public/`.

## Restore procedure (isolated only)

1. Provision isolated MySQL + empty app clone (never production).
2. Decrypt `.sql.enc` if needed:  
   `openssl enc -d -aes-256-cbc -pbkdf2 -in dump.sql.enc -out dump.sql -pass pass:<sha256(APP_KEY)>`
3. Restore: `mysql … < dump.sql`
4. Extract private zip into `storage/app/private`
5. Set matching `APP_KEY` from secure recovery vault
6. Run `php artisan migrate --force` only if schema drift expected
7. Verify login, sample matter, document download, invoice totals
8. Record RPO/RTO for the host (suggested targets: RPO ≤ 24h daily backups; RTO ≤ 8h for single VPS)

## Verified this phase (local WAMP)

| Check | Result |
|-------|--------|
| `backup:files` | **Pass** (zip + `backup:verify`) |
| `backup:database` (unencrypted local dump) | **Pass** (`advocate_suite_*.sql` ~273KB + verify) |
| Encrypted dump on production host | **Not executed** (no authorized production host) |
| Full DB restore into isolated staging DB | **Pending** — required before claiming DR verified |

Do not claim disaster recovery fully verified until an isolated restore into a separate database passes.
