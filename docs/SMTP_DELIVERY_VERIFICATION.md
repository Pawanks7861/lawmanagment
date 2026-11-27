# SMTP Delivery Verification

## Configuration

Use production/staging env examples. Prefer TLS (587) or SMTPS (465) with provider credentials from a secret store.

## Diagnostic command

```bash
php artisan mail:test you@example.com
```

This proves the mailer **accepted** the message. It does **not** by itself prove inbox delivery.

## Required proof for “verified delivery”

1. Configure real SMTP credentials on staging.
2. Run `mail:test` to a controlled mailbox.
3. Confirm message appears in inbox (not only provider API 250).
4. Force a failure (bad password) and confirm error logging + failed job behavior when queued.
5. Confirm hearing reminder email path respects user preferences and does not duplicate.

## Current status

| Item | Status |
|------|--------|
| Mailer code path | Pass |
| `mail:test` command | Pass (implemented) |
| Production inbox proof | **Blocked — credentials unavailable** |
| SPF/DKIM/DMARC | Document for operator DNS (external) |

Pilot may proceed with **in-app notifications only** if email is explicitly accepted as deferred.
