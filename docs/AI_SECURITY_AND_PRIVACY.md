# AI Security and Privacy

## Controls

- Chamber opt-in (`ai_settings.enabled`)
- Feature flags + Spatie `ai.use` / `ai.manage`
- Clients blocked from AI conversations
- Document download/view + scan gates before extraction
- Encrypted provider credentials
- Quotas enforced server-side
- Audit events without full prompt/document dumps by default
- Prompt-injection posture: retrieved text treated as untrusted; tool/actions require explicit user confirmation
- Source ID allow-list validation

## Non-claims

Permission checks and encryption are **not** DPDP certification. External provider training/retention terms depend on the chamber’s contract with that provider.
