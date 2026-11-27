# Court Provider Architecture — Phase 6A

## Interface

`App\Services\CourtProviders\CourtDataProviderInterface`

Capabilities are declared per provider. Unsupported operations throw `UnsupportedProviderOperationException`.

## Providers

| Key | Type | Live court? | Notes |
|-----|------|-------------|--------|
| `manual` | manual | No | Always available local fallback |
| `file_import` | file_import | No | Reuses `CauseListImportService` / `import_key` |
| `mock` | mock | No | Fictional fixtures; `is_test_data=true` |
| `authorized_external` | authorized_external | Yes (when configured) | HTTPS allowlist + credentials required |

Registry: `CourtDataProviderRegistry`.

## Configuration

- `config/court_providers.php`
- `COURT_PROVIDER_ALLOWED_HOSTS` — comma-separated HTTPS hosts (SSRF allowlist)
- `COURT_PROVIDER_MOCK_ENABLED` — default true for local/QA
- `COURT_PROVIDER_HTTP_TIMEOUT`

Credentials on `integration_connections` use Laravel `encrypted:array` and are **never** returned to the browser (`$hidden` + API serializers).

## Connectivity rule

A connection is marked `connected` only after a real provider `testConnection()` succeeds. The previous stub that always returned `true` has been replaced.

## Explicit non-claims

- No eCourts scraping / CAPTCHA bypass
- No hardcoded undocumented government endpoints
- Mock data must never be labelled as live court data in production UI
