# cPanel — developed Next UI + Laravel API

Your developed frontend is Next.js in `frontend/`. On cPanel that means:

| Host | Folder / runtime |
|------|------------------|
| `priya.buildify360.com` | Laravel → `public/` |
| `app.priya.buildify360.com` | Node → `frontend/` + `server.js` |

Login: **https://app.priya.buildify360.com/login**

### Laravel `.env`
```env
APP_URL=https://priya.buildify360.com
FRONTEND_URL=https://app.priya.buildify360.com
SESSION_DOMAIN=.priya.buildify360.com
SANCTUM_STATEFUL_DOMAINS=app.priya.buildify360.com,priya.buildify360.com
```

### Node app
- Application root: `.../frontend`
- Startup file: `server.js`
- Env: `NEXT_PUBLIC_API_URL=https://priya.buildify360.com`
- `npm ci && npm run build` then Restart

Do not use the Inertia shell on the apex domain as your product UI.
