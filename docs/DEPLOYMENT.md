# Deployment Guide — Advocate Suite

Phase 7 templates and runbook: `docs/PRODUCTION_ARCHITECTURE.md`, `docs/PRODUCTION_DEPLOYMENT_RUNBOOK.md`, `deploy/`.  
Phase 7C staging prerequisites and host verification procedure: `docs/PHASE_7C_STAGING_CHECKLIST.md`.  
Laravel 12 evaluation branch: `phase-7c/laravel-12-upgrade` (do not deploy/merge without approval).

Production env samples: `backend/.env.production.example`, `frontend/.env.production.example`.  
Staging: `backend/.env.staging.example`, `frontend/.env.staging.example`.

Pre-deploy: `php artisan production:check-config --strict`

## 1. Local development

See root `README.md`. Summary:

- PHP 8.2+ (prefer 8.3), Composer, MySQL 8, Node 20+
- Backend: `php artisan migrate --seed` then `php artisan serve` on `:8000`
- Frontend: `npm run dev` on `:3000`
- Queue (optional local): `php artisan queue:work`
- Scheduler (optional): `php artisan schedule:work`

## 2. Environment variables

### Backend (`backend/.env`)

```env
APP_NAME="Advocate Suite"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://api.example.com
APP_TIMEZONE=Asia/Kolkata
FRONTEND_URL=https://app.example.com

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=advocate_suite
DB_USERNAME=advocate_app
DB_PASSWORD=strong-secret

SESSION_DRIVER=database
SESSION_DOMAIN=.example.com
SESSION_SECURE_COOKIE=true
SANCTUM_STATEFUL_DOMAINS=app.example.com

QUEUE_CONNECTION=database
FILESYSTEM_DISK=local
MAIL_MAILER=smtp
# configure SMTP for real email delivery

# Phase 6A court providers (optional live external)
COURT_PROVIDER_ALLOWED_HOSTS=
COURT_PROVIDER_MOCK_ENABLED=true
COURT_PROVIDER_HTTP_TIMEOUT=15

# Optional malware scanner (never marks unscanned files clean when disabled)
MALWARE_SCANNER_ENABLED=false
MALWARE_SCANNER_DRIVER=null
MALWARE_SCANNER_URL=
MALWARE_SCANNER_API_KEY=
MALWARE_SCANNER_TIMEOUT=30
```

### Frontend (`frontend/.env.production`)

```env
NEXT_PUBLIC_API_URL=https://api.example.com
NEXT_PUBLIC_APP_NAME=Advocate Suite
```

## 3. Linux VPS — Laravel API

1. Install PHP 8.3-FPM, MySQL/MariaDB, Nginx, Composer, Supervisor.
2. Deploy `backend/` outside the web root; point Nginx `root` to `backend/public`.
3. `composer install --no-dev -o`
4. Set `.env`, `php artisan key:generate`, migrate (no demo seed in production).
5. `php artisan storage:link` only if public assets needed — **do not** expose private document disk.
6. Permissions: `storage/` and `bootstrap/cache/` writable by PHP-FPM user.
7. Supervisor workers for `queue:work` (required for document scan jobs, hearing reminders, and optional court sync jobs).
8. Cron: `* * * * * php /path/to/artisan schedule:run` (includes hearing reminders and court-sync dispatcher; auto-sync only runs for connections with `auto_sync_enabled`).
8d. For live court providers: set `COURT_PROVIDER_ALLOWED_HOSTS`, store credentials via Settings → Court Integrations, run Test Connection successfully before claiming live integration. Keep `COURT_PROVIDER_MOCK_ENABLED=false` in production if mock must be unavailable.
8e. AI (Phase 6C) is optional and **disabled by default**. Configure via Settings → AI Configuration. For `openai_compatible`, store the API key in chamber AI settings (encrypted). Do not set production to `mock`. Do not claim live research coverage beyond chamber-registered sources.
8f. Phase 6D PWA: serve `frontend/public/manifest.webmanifest`, `/icons/*`, and `/sw.js` from the Next.js origin over HTTPS. Do not enable aggressive CDN caching of authenticated HTML/API responses. Sensitive offline storage is intentionally disabled.
8b. Publish DomPDF assets if needed; ensure `storage/` writable for temporary PDF rendering.
8c. Encourage or require 2FA via chamber security setting after go-live; do not force-enable in a way that locks existing users without recovery support.
9. TLS via Let's Encrypt; force HTTPS.
10. Restrict DB user privileges to the application database only.

## 4. Next.js hosting

Next.js App Router needs a **Node.js** runtime (or compatible serverless platform).

Do **not** assume uploading the Next.js build into PHP `public_html` will run SSR features.

Options:

- Same VPS with Node process manager (PM2) behind Nginx reverse proxy for `app.example.com`
- Managed Node hosting (Vercel, Railway, etc.) pointing `NEXT_PUBLIC_API_URL` at the Laravel API

Build:

```bash
cd frontend
npm ci
npm run build
npm run start   # or PM2
```

## 5. Cookie / CORS production checklist

- Shared parent domain for session cookies
- `supports_credentials: true` and explicit frontend origin allowlist
- Secure + SameSite settings appropriate to your topology
- CSRF cookie flow still required for cookie sessions

## 6. File storage

- Private documents: `storage/app/private/` (or S3 private bucket with signed downloads via API)
- Never serve confidential files from a public CDN URL without authorization
- Optional malware scan adapter: display scan status honestly; do not claim clean without a scanner

## 7. Backups

- Nightly MySQL dumps + encrypted off-site copy (`php artisan backup:database --encrypt`)
- Backup private document storage (`php artisan backup:files`)
- Verify artifacts: `php artisan backup:verify {file}`
- **Phase 7B:** Isolated restore drill documented in `docs/PHASE_7B_RESTORE_VERIFICATION.md` (restore into a separate database — never overwrite production)
- Encryption uses OpenSSL AES-256-CBC + PBKDF2; passphrase derived from `APP_KEY` — escrow the key or encrypted dumps are unrecoverable
- On Windows hosts, ensure `openssl` / `mysqldump` are on PATH or reachable via the command’s built-in fallbacks (Git OpenSSL, WAMP MySQL)
- Test restore quarterly on staging
- Retention subject to lawful requirements (DPDP and professional obligations)

## 7b. Host readiness (Phase 7B)

Target host verification is recorded in `docs/PHASE_7B_HOST_VERIFICATION.md`.  
Do **not** claim staging HTTPS, Supervisor workers, or SMTP delivery without evidence from an authorized host. Templates remain under `deploy/` and this guide.

## 8. Logging & monitoring

- Laravel `LOG_CHANNEL=stack` → files or centralized logging
- Do not enable `APP_DEBUG` in production
- Monitor queue failures and disk usage for document storage

## 9. Security hardening

- Rate-limit authentication routes
- Security headers at Nginx (HSTS, X-Frame-Options, CSP tuned for the app)
- Dependency audits: `composer audit`, `npm audit` (see `docs/PHASE_7B_DEPENDENCY_SECURITY.md`)
- Frontend: keep `overrides.postcss` at a patched ≥8.5.33 while on Next 15; do not run `npm audit fix --force`
- Separate platform-admin access from chamber data by default
- Pilot notification mode: in-app first until SMTP inbox proof in `docs/PHASE_7B_SMTP_VERIFICATION.md`
