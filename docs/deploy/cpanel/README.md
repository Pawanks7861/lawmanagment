# cPanel Option B templates

Full step-by-step: **[docs/CPANEL_OPTION_B.md](../../CPANEL_OPTION_B.md)**

Summary:

1. Main domain → Laravel `public/`
2. Subdomain `app.` → Node.js app rooted at `resources/frontend/`
3. Startup file: `resources/frontend/server.js`
4. Env: Laravel `FRONTEND_URL` + `SESSION_DOMAIN=.yourdomain` + Next `NEXT_PUBLIC_API_URL`
