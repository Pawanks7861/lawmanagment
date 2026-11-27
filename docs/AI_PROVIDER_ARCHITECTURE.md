# AI Provider Architecture

## Modes

| Provider | Purpose |
|----------|---------|
| `disabled` | Default. No generation. Suite works normally. |
| `mock` | Local/QA only. Labeled fictional test output. |
| `openai_compatible` | Documented OpenAI Chat Completions HTTP API (`/v1/chat/completions`, `/v1/models`) via Laravel `Http` + bearer token. Compatible base URLs (e.g. Azure OpenAI gateway) may be set explicitly. |

## Components

- `App\AI\Contracts\AIProviderInterface`
- `App\AI\Providers\{Disabled,Mock,OpenAICompatible}AIProvider`
- `App\AI\Services\AIProviderManager` — resolves provider from `ai_settings`
- `App\AI\Services\AIOrchestrator` — quotas, generation rows, audit, source ID validation

## Credentials

Stored on `ai_settings.credentials` as `encrypted:array`, `$hidden`. API responses expose `has_api_key` only.

## External blocker

Live generation with `openai_compatible` requires a valid API key, network egress, and chamber acknowledgment of data-processing terms. Automated tests use **mock** only.
