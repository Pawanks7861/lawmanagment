# Advocate Suite

Premium Legal Practice Management System for Indian advocates, chambers, and law firms.

## Important

Your **developed product UI is in `frontend/`**. We do not throw that away.

- **Use the full app:** http://localhost:3000/login  
- **API:** http://localhost:8010  
- Inertia under Laravel is the **migration target** (tiwanaerp-style single host), done by **porting screens**, not by deleting them.

## Local run (full product)

```powershell
# Terminal 1 — API
C:\wamp64\bin\php\php8.3.6\php.exe artisan serve --host=127.0.0.1 --port=8010

# Terminal 2 — developed UI
cd frontend
npm install
copy .env.example .env.local   # NEXT_PUBLIC_API_URL=http://localhost:8010
npm run dev
```

Open **http://localhost:3000/login**

| Email | Password |
|-------|----------|
| `admin@advocatesuite.local` | `Password@123` |

## Docs

- [Architecture](docs/ARCHITECTURE.md)
- [Deployment](docs/DEPLOYMENT.md)
