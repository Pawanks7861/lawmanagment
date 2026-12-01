# Live full UI (Inertia + Vue 3)

`https://priya.buildify360.com` serves the full Advocate Suite UI from Laravel Inertia.

Build assets from the **repo root**:

```bash
npm ci && npm run build
```

Deploy `public/build` with PHP. There is no Next.js / `resources/frontend` app and no separate Node process for the UI.

See `docs/CPANEL_OPTION_B.md` and `docs/LIVE_DEPLOY_CHECKLIST.md`.
