# Court Integration Security — Phase 6A

## Controls

| Control | Implementation |
|---------|----------------|
| Chamber isolation | BelongsToChamber scopes + Matter policies on case routes |
| Credential secrecy | `encrypted:array`, hidden from JSON, write-only updates |
| SSRF | HTTPS-only base_url + `COURT_PROVIDER_ALLOWED_HOSTS` |
| No auto-overwrite | Proposals require accept; missing fields ignored |
| Duplicate sync lock | Cache lock `court-sync:{case}:{connection}` |
| Order duplicates | Unique external source records per connection+external_id+type |
| Client portal | No automatic unverified court-update portal push |
| Platform admin | No matter payloads via chamber integration APIs |
| Malware scan | Order file download path unchanged; metadata-only by default |

## Provider status honesty

- `connected` only after successful real test  
- Mock/manual/file never presented as Government of India feeds  
- Authorized external remains pending until allowlist + credentials + contract  

## Deployer checklist

1. Set `COURT_PROVIDER_ALLOWED_HOSTS` before enabling live providers  
2. Keep `COURT_PROVIDER_MOCK_ENABLED=false` in production if mock must be unavailable  
3. Run queue worker + `schedule:run` for optional auto-sync  
4. Review DPDP / provider DPA before processing personal data via a commercial API  
