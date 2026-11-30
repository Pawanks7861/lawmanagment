# State Machine Audit — Advocate Suite

**Audit date:** 2026-11-21  
**Scope:** `backend/` (Laravel API) + `resources/frontend/` (Next.js SPA)  
**Method:** Static code inspection (models, migrations, controllers, services, jobs, policies, frontend types and API adapters). **Database row inspection was not run in this audit**; observed values below are from code, seeders, and tests unless marked *DB inspection recommended*.

## Executive summary

Advocate Suite uses **string columns** (and a few booleans/timestamps) for lifecycle state. Only **DocumentScan** has a dedicated constant class (`App\Support\DocumentScanStatus`). A handful of endpoints use `Rule::in(...)`; most status fields are **free-form strings** validated only by `max:N`.

**Highest-risk mismatches:**

| Area | Issue |
|------|--------|
| **Task** | Backend canonical values: `pending`, `completed`, … Frontend kanban/UI: `todo`, `done`. Adapter in `resources/frontend/src/lib/api/tasks.ts` maps at the HTTP boundary only. |
| **ClientUpdate** | Lifecycle expressed as `visible_to_client` boolean + `approved_at`, not a `status` column. |
| **Hearing preparation** | UI documents `not_started` / `in_progress` / `ready`; API allows any string ≤100 chars; `complete` workflow does not persist preparation on the completed hearing. |
| **Invoice** | `paid` / `partially_paid` mutated only in `InvoiceService::refreshOutstanding` (no dedicated transition API). |
| **Invitation** | Created `pending` then immediately set `accepted` in same request (no token acceptance flow). |
| **ConflictCheck** | `conflict_checks` table + model exist; live API is stateless search (`ConflictCheckService`) with **no writes** to the table. |

---

## Inventory conventions

For each lifecycle field:

| Column | Meaning |
|--------|---------|
| **Model / table / column** | Persistence location |
| **Observed values** | From code paths (constants, `Rule::in`, defaults, seeders, UI selects) |
| **Mutators** | Who writes the field |
| **Validation** | `free-form`, `Rule::in`, or `constants class` |
| **UI** | Frontend mapping |
| **Soft delete** | Laravel `deleted_at` vs business status |
| **Duplicate truth** | Competing signals |
| **Recommendation** | `enum`, `transition service`, `classification only`, or `leave as-is` |

---

## 1. DocumentScan (`documents.scan_status`, `document_versions.scan_status`)

| | |
|--|--|
| **Model** | `App\Models\Document`, `App\Models\DocumentVersion` |
| **Columns** | `scan_status` (string, default `pending` per migration `2026_11_21_130000_extend_documents_portal_tables`) |
| **Observed values** | `pending`, `scanning`, `clean`, `infected`, `scan_failed`, `skipped` (`DocumentScanStatus::ALL`) |
| **Mutators** | `DocumentController` (upload, new version, `rescan`), `ScanDocumentJob`, `PortalDocumentController` (portal upload path), `MalwareScannerInterface` implementations via job |
| **Validation** | Filter query uses `in_array(..., DocumentScanStatus::ALL)`; **no** `Rule::in` on write (job/scanner sets values) |
| **UI** | `StatusBadge` custom labels; `isDocumentDownloadAllowed` / `downloadBlockedMessage` in `resources/frontend/src/lib/api/documents.ts`; chamber + portal document pages |
| **Soft delete** | `documents` uses `SoftDeletes` (archive). Scan status is independent of archive. |
| **Duplicate truth** | Document header `scan_status` vs per-version `scan_status` — kept in sync on upload/rescan/job for latest version; older versions retain historical scan status. |
| **Recommendation** | **PHP enum** mirroring `DocumentScanStatus` + **`DocumentScanTransitionService`** invoked only from controller job dispatch and `ScanDocumentJob`. |

**Transition sketch (implemented implicitly):**

`pending` → `scanning` → (`clean` \| `infected` \| `scan_failed` \| `skipped`)

`rescan` resets to initial upload status (`pending` from `DocumentMalwareService::initialUploadStatus`) then re-queues job.

**Notes:**

- `NullMalwareScanner` may return `skipped` or leave `pending`; `HttpMalwareScanner` returns `scan_failed` on errors.
- `DocumentMalwareService::initialUploadStatus` always returns `pending` (not `skipped`) on upload even when scanner disabled.

---

## 2. Invoice (`invoices.status`)

| | |
|--|--|
| **Model** | `App\Models\Invoice` |
| **Column** | `status` (default `draft`) |
| **Observed values** | `draft`, `finalized`, `void`, `partially_paid`, `paid` (from `InvoiceService` and tests) |
| **Mutators** | `InvoiceController::store` (`draft`), `InvoiceService::finalize`, `InvoiceService::void`, `InvoiceService::refreshOutstanding` (payment-driven → `partially_paid` / `paid`), `PaymentAllocationService` → `refreshOutstanding` |
| **Validation** | **Free-form** on model; business rules in service (`InvalidArgumentException`) and `InvoicePolicy` (`update` only when `draft`) |
| **UI** | `StatusBadge`; invoices list/detail (`resources/frontend/src/app/(chamber)/fees/...`) |
| **Soft delete** | `SoftDeletes` on invoices — distinct from `void` |
| **Duplicate truth** | `status` vs `amount_paid` / `outstanding_amount` / allocations — status derived for finalized invoices |
| **Recommendation** | **Enum + `InvoiceTransitionService`**. Keep payment-driven transitions inside `refreshOutstanding` but route all status writes through one service. |

---

## 3. HearingStatus (`hearings.status`)

| | |
|--|--|
| **Model** | `App\Models\Hearing` |
| **Column** | `status` (default `scheduled`) |
| **Observed values** | `scheduled`, `completed`, `adjourned`, `cancelled` (`HearingController` rules); seeder uses `scheduled` |
| **Mutators** | `HearingService::create` / `update` (passthrough), `HearingService::complete` (forces `completed`), conflict queries exclude `cancelled` / `completed` |
| **Validation** | `Rule::in(['scheduled', 'completed', 'adjourned', 'cancelled'])` on PATCH; **complete endpoint does not accept `status`** (always completed in service) |
| **UI** | Hearings list filter; `StatusBadge`; complete flow sets hearing completed via API |
| **Soft delete** | `SoftDeletes` on hearings |
| **Duplicate truth** | `HearingOutcome` records + `hearing_histories` event log overlap with status (audit, not second status) |
| **Recommendation** | **Enum + `HearingTransitionService`**; restrict direct `$hearing->update(['status' => ...])` outside service. |

---

## 4. HearingPreparation (`hearings.preparation_status`)

| | |
|--|--|
| **Model** | `App\Models\Hearing` |
| **Column** | `preparation_status` (nullable string) |
| **Observed values** | Seeder: `not_started`, `in_progress`; UI select: `not_started`, `in_progress`, `ready`; completion spawn sets `not_started` on **next** hearing only |
| **Mutators** | `HearingService::create` / `update` (passthrough), `HearingService::complete` (next hearing only) |
| **Validation** | **Free-form** `string|max:100` |
| **UI** | Hearing detail preparation select; `PreparationStatus` type in `api.ts` (documented values + `string` escape) |
| **Soft delete** | N/A (column on hearing) |
| **Duplicate truth** | UI implied enum vs DB free text |
| **Recommendation** | **Enum** (3 values) + transitions via `HearingTransitionService::updatePreparation`. Fix: complete workflow should not send preparation in complete payload unless persisted on current hearing. |

---

## 5. Hearing listing (`hearings.listing_status`)

| | |
|--|--|
| **Column** | `listing_status` (nullable string) |
| **Observed values** | Seeder: `listed`; otherwise unconstrained |
| **Mutators** | `HearingService::update` / create map |
| **Validation** | Free-form `max:100` |
| **UI** | Exposed in API resource; limited UI |
| **Recommendation** | **Classification** (optional enum later) or leave as free text for court-specific vocabulary. |

---

## 6. Task (`tasks.status`)

| | |
|--|--|
| **Model** | `App\Models\Task` |
| **Column** | `status` (default `pending`) |
| **Observed values (backend)** | `pending`, `in_progress`, `blocked`, `completed`, `cancelled` |
| **Observed values (frontend)** | `todo`, `in_progress`, `done`, `cancelled` (types); kanban columns: todo / in_progress / done only |
| **Mutators** | `TaskController::store` / `update`, `updateStatus`, `HearingService::complete` (creates tasks as `pending`) |
| **Validation** | `Rule::in([...5 backend values...])` |
| **UI** | `resources/frontend/src/lib/api/tasks.ts` maps `todo`↔`pending`, `done`↔`completed`; task pages use UI labels; **kanban does not show `blocked` or `cancelled` columns** |
| **Soft delete** | `SoftDeletes` (delete endpoint) |
| **Duplicate truth** | Frontend alias vs DB canonical; server kanban (`layout=kanban`) uses backend keys — **not wired from current tasks page** |
| **Recommendation** | **Enum (`TaskStatus`)** + single transition service. **Normalize**: either adopt backend vocabulary in UI or add API alias layer consistently including kanban endpoint. |

**Related (not task.status):** `task_checklists.is_completed` boolean toggled via `TaskChecklistController` — separate micro-lifecycle.

---

## 7. LegalDeadline (`legal_deadlines.status`)

| | |
|--|--|
| **Model** | `App\Models\LegalDeadline` |
| **Column** | `status` (default `pending`) |
| **Observed values** | `pending`, `met`, `missed`, `cancelled` |
| **Mutators** | `LegalDeadlineController` create/update |
| **Validation** | `Rule::in` for status |
| **UI** | Types list optional `status`; limited dedicated UI |
| **Soft delete** | `SoftDeletes` |
| **Recommendation** | **Enum**; optional automatic `missed` job (not present today). |

---

## 8. DeadlineVerification (`legal_deadlines.verification_status`)

| | |
|--|--|
| **Column** | `verification_status` (default `unverified`) |
| **Observed values** | `unverified`, `verified`, `disputed` |
| **Mutators** | `LegalDeadlineController` (default `unverified` on create) |
| **Validation** | `Rule::in` |
| **UI** | Filter param supported; minimal UI |
| **Recommendation** | **Enum**; orthogonal to `status` (two-axis model is correct). |

---

## 9. TwoFactor enrollment (user columns)

| | |
|--|--|
| **Model** | `App\Models\User` |
| **Fields** | `two_factor_secret`, `two_factor_confirmed_at`, `two_factor_recovery_codes`, `two_factor_failed_attempts`, `two_factor_locked_until` |
| **Derived states (code)** | Disabled (`confirmed_at` null, secret null); Pending setup (secret set, `confirmed_at` null); Enabled (`confirmed_at` set); Challenge lock (`locked_until` future) |
| **Mutators** | `TwoFactorService` (setup, confirm, disable, recovery regen, challenge verify/fail); `TwoFactorSetupController`, `TwoFactorManageController`, `TwoFactorChallengeController` |
| **Validation** | Service-level `ValidationException`, not column enums |
| **UI** | Login challenge flow; `resources/frontend/src/app/(chamber)/settings/security/page.tsx`; `two_factor_enabled` on `/me` |
| **Chamber policy** | `chamber_settings` key `require_two_factor` via `ChamberSecuritySettings` — affects login payload flags, not user column |
| **Recommendation** | **`TwoFactorEnrollment` enum (derived)** + document transitions; optional persisted `two_factor_status` only if querying enrolled users at scale (*not required now*). |

---

## 10. UserStatus (`users.status`)

| | |
|--|--|
| **Column** | `status` (default `active`) |
| **Observed values** | `active` (seeders, invitations, tests); no centralized list |
| **Mutators** | `User::create` in `InvitationController`; seeders — **no admin API found to deactivate users** |
| **Validation** | No dedicated request rules located |
| **UI** | Exposed on `/me` |
| **Soft delete** | `SoftDeletes` on users |
| **Duplicate truth** | `users.status` vs `chamber_members.status` vs Spatie roles |
| **Recommendation** | **Enum** + admin transition endpoints when built; until then **classification**. |

---

## 11. Client onboarding (`clients.onboarding_status`)

| | |
|--|--|
| **Column** | `onboarding_status` (default `active`) |
| **Observed values** | UI: `active`, `prospect`, `inactive` |
| **Mutators** | `ClientController::update`, `ClientService::create` |
| **Validation** | Free-form `string|max:50` |
| **UI** | `ClientForm` select + list badges |
| **Soft delete** | Client `SoftDeletes` via `archive` — separate from onboarding status |
| **Recommendation** | **Enum `ClientOnboardingStatus`** (not a workflow SM — few transitions). |

---

## 12. ClientUpdate (approval lifecycle)

| | |
|--|--|
| **Model** | `App\Models\ClientUpdate` |
| **Columns** | `visible_to_client` (bool, default false), `approved_at`, `approved_by` |
| **Observed states** | Draft (false, null), Published (true, `approved_at` set) — **inferred**, no `status` column |
| **Mutators** | `ClientUpdateController::store` (draft), `approve` |
| **Validation** | No status field |
| **UI** | **No chamber frontend** under `resources/frontend/src` for client-updates (API only); portal lists `visible_to_client = true` |
| **Recommendation** | Add **`status`** enum (`draft`, `published`, `rejected` optional) **additively**; backfill from boolean (see migration plan). **`ClientUpdateTransitionService`**. |

---

## 13. MatterStatus (`matters.status`)

| | |
|--|--|
| **Column** | `status` (default `open`) |
| **Observed values** | Seeder: `open`, `closed`; `StatusBadge` knows `open` / `closed` |
| **Mutators** | `MatterService::create` / `update` |
| **Validation** | Free-form `max:50` |
| **UI** | Matter detail/list badges; form schema does not expose status on create |
| **Soft delete** | `archive` → `delete()` soft delete |
| **Duplicate truth** | `deleted_at` archived matters vs `status=closed` |
| **Recommendation** | **Enum** for business status; keep archive as soft delete; document that **closed ≠ archived**. |

---

## 14. FeeAgreement (`fee_agreements.status`)

| | |
|--|--|
| **Column** | `status` (default `active`) |
| **Observed values** | Default `active`; destroy = soft delete ("archived" message) — no explicit `inactive` in code |
| **Mutators** | `FeeAgreementController` |
| **Validation** | Free-form `max:32` on write |
| **UI** | Fee agreement types as string |
| **Soft delete** | Yes — overlaps "archive" wording |
| **Recommendation** | **Enum** (`active`, `superseded`, `terminated`) + transition service; align soft-delete with `terminated` or keep delete as archive-only. |

---

## 15. GeneratedDocument (`generated_documents.status`)

| | |
|--|--|
| **Column** | `status` (default `draft`) |
| **Observed values** | Only `draft` set in `GenerateDocumentService::saveDraft` |
| **Mutators** | `DocumentTemplateController::generate` → service |
| **Validation** | None |
| **UI** | Template generation preview/draft |
| **Recommendation** | Plan enum `draft`, `final`, `superseded` when PDF export from generated body is added; **transition service stub OK**. |

---

## 16. Invitation (`user_invitations.status`)

| | |
|--|--|
| **Column** | `status` (default `pending`) |
| **Observed values** | `pending`, `accepted` (controller); `expires_at`, `accepted_at` |
| **Mutators** | `InvitationController::store` only |
| **Validation** | None on status |
| **UI** | Team/portal flows minimal |
| **Behavior** | Invitation row created `pending` then **updated to `accepted` in same transaction** after auto-provisioning user — token flow not implemented |
| **Recommendation** | **Enum** + real transitions (`pending` → `accepted` \| `expired` \| `revoked`) when email/token acceptance is built. |

---

## 17. ConflictCheck

| | |
|--|--|
| **Table** | `conflict_checks` (`status` default `pending`) |
| **Model** | `App\Models\ConflictCheck` — minimal, **unused in HTTP layer** |
| **Live API** | `GET /conflict-check?q=` → `ConflictCheckService::search` (read-only fuzzy match) |
| **Recommendation** | If persisting reviews: **enum** on `conflict_checks.status` + `ConflictCheckTransitionService`; else drop table from mental model and treat search as **non-stateful**. |

---

## Secondary lifecycle fields (documented, lower priority)

| Domain | Field | Notes |
|--------|-------|--------|
| `chamber_members` | `status` | Default `active`; set in invitations |
| `cause_list_entries` | `match_status` | `unmatched` / `matched` via `CauseListEntryController::attemptMatch` |
| `physical_files` | `status` | Default `in_office`; free-form |
| `court_cases` | `status` | Default `active`; free-form in forms |
| `integration_connections` | `status` | Default `inactive` |
| `external_sync_runs` | `status` | Default `pending` |
| `app_notifications` | `read_at` | Read/unread via `NotificationController` |
| `documents` | `SoftDeletes` | Archive endpoint |

---

## SoftDeletes vs business status (summary)

| Entity | Business status column | Archive mechanism |
|--------|------------------------|-------------------|
| Client / Matter / Document / Task / Hearing / Invoice / FeeAgreement / LegalDeadline | Various `status` / `onboarding_status` / `scan_status` | `delete()` soft delete (API named "archive" for several) |
| User | `status` | `deleted_at` |
| ClientUpdate | boolean visibility | Hard row (no soft delete) |

**Risk:** Operators may set `matter.status = closed` while matter remains active in lists, or soft-archive while status still `open`. No guardrails today.

---

## Validation coverage matrix

| Field | Rule::in / constants | Free-form |
|-------|----------------------|-----------|
| Document scan | constants for reads | writes via job |
| Task status | Yes | — |
| Hearing status | Yes | — |
| Hearing preparation | — | Yes |
| Legal deadline status + verification | Yes | — |
| Invoice status | — | Yes (service guards) |
| Fee agreement status | — | Yes |
| Matter / client status | — | Yes |
| Client update | — | N/A (boolean) |

---

## Frontend ↔ backend status mapping reference

| Feature | Backend | Frontend | Adapter |
|---------|---------|----------|---------|
| Tasks | `pending`, `completed`, … | `todo`, `done`, … | `tasks.ts` `toApiStatus` / `fromApiStatus` |
| Hearings | `scheduled`, … | Same in filters | None |
| Document scan | snake_case | Same | Download helpers |
| Client onboarding | any string | `active` / `prospect` / `inactive` | None |
| Preparation | any string | 3-value select | None |

---

## DB inspection checklist (*recommended follow-up*)

Run against target environment (read-only):

```sql
SELECT status, COUNT(*) FROM tasks GROUP BY status;
SELECT status, COUNT(*) FROM invoices GROUP BY status;
SELECT scan_status, COUNT(*) FROM documents GROUP BY scan_status;
SELECT preparation_status, COUNT(*) FROM hearings GROUP BY preparation_status;
SELECT onboarding_status, COUNT(*) FROM clients GROUP BY onboarding_status;
SELECT visible_to_client, COUNT(*) FROM client_updates GROUP BY visible_to_client;
```

Compare results to this document; alias values (`todo` in DB would indicate a bug — should only appear if written without adapter).

---

## Required corrections (prioritized)

1. **P0 — Task vocabulary:** Align UI kanban with backend or extend adapter to `blocked` / `cancelled`; document canonical storage as backend enums.
2. **P0 — ClientUpdate:** Introduce explicit `status` while keeping `visible_to_client` for backward compatibility during migration.
3. **P1 — Document scan:** Centralize transitions; ensure version/header sync rules stay in one service.
4. **P1 — Invoice:** Explicit transition service; document that `paid` is payment-derived.
5. **P1 — Hearing preparation:** Constrain to enum; fix complete payload vs persistence gap.
6. **P2 — Invitation / ConflictCheck:** Implement real state machines when product flows exist; until then mark as provisional.

---

*This audit does not modify application logic. Implementation tracks are described in `STATE_MACHINE_ARCHITECTURE.md`, `STATE_MACHINE_TRANSITIONS.md`, and `STATE_MACHINE_MIGRATION_PLAN.md`.*
## Live database value inventory (2026-11-21)

Inspected MySQL `advocate_suite` (read-only). Counts by value:

| Field | Values observed |
|-------|-----------------|
| matters.status | open (10), closed (3) |
| court_cases.status | active (6) |
| hearings.status | scheduled (16) |
| hearings.preparation_status | in_progress (5), not_started (5), NULL (6) |
| hearings.listing_status | listed (10), NULL (6) |
| tasks.status | pending (5), in_progress (1) |
| legal_deadlines.status | pending (1) |
| legal_deadlines.verification_status | unverified (1) |
| documents.scan_status | clean (3), pending (5) |
| invoices.status | draft (1), partially_paid (1) |
| fee_agreements.status | active (1) |
| clients.onboarding_status | active (24) |
| users.status | active (4) |
| chamber_members.status | active (4) |
| client_updates.visible_to_client | 1 (1) — boolean true |
| cause_list_entries.match_status | matched (1) |

No unexpected legacy values requiring manual remapping for Phase 2–3 enums. Hearing NULL preparation/listing must coerce to `not_started` / `unlisted` (or remain nullable with enum casting careful).

