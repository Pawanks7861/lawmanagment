# Incident Response — Advocate Suite

## Severity

| Level | Examples |
|-------|----------|
| Sev-1 | Cross-chamber data exposure, ransomware on document store, APP_KEY leak |
| Sev-2 | Auth bypass, mass failed jobs, prolonged outage |
| Sev-3 | Single-user access defect, SMTP outage, scanner downtime |

## Immediate actions

1. Preserve logs (do not wipe).
2. Rotate compromised secrets (API keys, SMTP, DB password) from a clean admin session.
3. Suspend affected users / disable chamber integrations if abuse suspected.
4. Take fresh encrypted backup **if** systems still trustworthy; otherwise isolate first.
5. Notify chamber owners / counsel per contract — engineering does not replace legal notification duties under DPDP.

## Do not log in incidents tooling

Passwords, session tokens, recovery codes, raw API keys, full prompts, full legal document bodies.

## Contacts

Maintain an operator-owned escalation list (hosting, DB, security, chamber lead). Not stored in this repo.
