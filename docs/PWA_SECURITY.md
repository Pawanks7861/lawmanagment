# PWA Security (Phase 6D)

## What is implemented

- Installable `manifest.webmanifest` (charcoal theme, start URL `/my-legal-day`)
- App icons under `/icons/`
- Service worker `public/sw.js` registered from `PwaRegister`
- Online/offline indicator for reconnect awareness

## Explicit non-goals / limitations

| Capability | Status |
|------------|--------|
| Cache all cases/clients/documents offline | **Not implemented** (confidentiality) |
| Offline hearing notes DB | **Not implemented** — sensitive actions stay online-only |
| Credential storage in SW / localStorage | **Forbidden** — Sanctum cookies only |
| Cross-user shared-device offline vault | **Out of scope** |

## Cache rules

Service worker (`advocate-suite-shell-v2`) may cache only:

- `/offline.html` (public, non-confidential)
- `/manifest.webmanifest`
- `/icons/*`

It **never** caches `/api/*`, `/sanctum/*`, exports, document downloads, or authenticated HTML shells. Navigation is network-only with `/offline.html` fallback.

## Safe reconnection

When offline, the UI states that sensitive case actions remain online-only. After `online`, clients rely on normal API refetch (React Query) — no silent “saved locally” claims.
