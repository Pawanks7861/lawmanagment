# cPanel Option B templates

Full step-by-step: **[docs/CPANEL_OPTION_B.md](../../CPANEL_OPTION_B.md)**

Summary:

1. Main domain → Laravel `public/`
2. Build Vite assets: `npm ci && npm run build`
3. Env: `FRONTEND_URL` = `APP_URL` (same host)
4. No Node.js long-running UI process; no `app.` subdomain
