# Architecture

Browser → Laravel (Inertia + Vue 3) on the same origin
         → `/api/v1` Sanctum JSON API (integrations / optional clients)

Vite builds `resources/js` into `public/build`.

Next.js has been removed from this repository. Product screens live under `resources/js/Pages`.
