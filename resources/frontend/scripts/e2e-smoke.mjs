#!/usr/bin/env node
console.log(`
Advocate Suite E2E smoke check (no servers started)

Before running Playwright:

  1. Backend:  cd backend && php artisan serve   (http://localhost:8000)
  2. Seed:     php artisan db:seed --class=DemoSeeder  (if empty DB)
  3. Frontend: cd frontend && npm run dev        (http://localhost:3000)

Then: npm run test:e2e

Config uses reuseExistingServer for the Next dev server.
`);
process.exit(0);