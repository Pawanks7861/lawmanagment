# Proposed Transition Maps

Transitions below describe **planned** behavior consolidated from current code paths and intended corrections.  
**Legend:** `(s)` = side effect; edges marked **today** exist in code; **planned** = not fully enforced yet.

---

## DocumentScan

**States:** `pending`, `scanning`, `clean`, `infected`, `scan_failed`, `skipped`

| From | To | Trigger | Notes |
|------|-----|---------|-------|
| — | `pending` | Upload / new version / rescan queued | **today** via `DocumentMalwareService::initialUploadStatus` |
| `pending` | `scanning` | `ScanDocumentJob` start | **today** |
| `scanning` | `clean` | Scanner success | **today** |
| `scanning` | `infected` | Scanner malware | **today** |
| `scanning` | `scan_failed` | Scanner error | **today** |
| `scanning` | `skipped` | `NullMalwareScanner` + chamber skip policy | **today** |
| `scanning` | `pending` | `NullMalwareScanner` without skip | **today** (stuck pending until policy change) |
| `scan_failed` | `pending` | `rescan` | **today** |
| `infected` | `pending` | `rescan` (quarantine managers only) | **today** policy-gated |
| `clean` | `pending` | New file version on document | **today** |

**Forbidden:** `clean` → `infected` without rescan; `infected` → `clean` without scan job (admin override **not** implemented — **planned** explicit override transition with audit).

**Dual column:** `document_versions.scan_status` follows same edges per version; document aggregate mirrors latest version.

```
                    ┌─────────────┐
         upload     │   pending   │◄──── rescan ────┐
            ───────►└──────┬──────┘                 │
                           │ job start              │
                           ▼                        │
                    ┌─────────────┐                 │
                    │  scanning   │                 │
                    └──────┬──────┘                 │
           ┌───────────────┼───────────────┐        │
           ▼               ▼               ▼        │
       ┌───────┐    ┌──────────┐    ┌─────────┐    │
       │ clean │    │ infected │    │scan_fail│────┘
       └───────┘    └──────────┘    └─────────┘
           ▲               │
           └──── skipped ───┘ (scanner disabled path)
```

---

## Invoice

**States:** `draft`, `finalized`, `partially_paid`, `paid`, `void`

| From | To | Trigger | Notes |
|------|-----|---------|-------|
| — | `draft` | `InvoiceController::store` | **today** |
| `draft` | `draft` | `recalculateDraft` | **today** |
| `draft` | `finalized` | `finalize` | **today** (s) assigns invoice number, `finalized_at` |
| `finalized` | `partially_paid` | Payment allocation | **today** via `refreshOutstanding` |
| `finalized` | `paid` | Full allocation | **today** |
| `partially_paid` | `paid` | Further allocation | **today** |
| `partially_paid` | `partially_paid` | Partial payment | **today** |
| `draft` \| `finalized` \| `partially_paid` | `void` | `void` with reason | **today**; blocked if payments **today** |
| `void` | * | — | **forbidden** |
| `paid` | `void` | — | **forbidden** **today** |
| `finalized` | `draft` | — | **forbidden** **planned** |

**Derived rule:** Only `finalized` family receives payment-driven transitions; `draft` never becomes `paid` without finalize.

```
  draft ──finalize──► finalized ──payments──► partially_paid ──► paid
    │                      │
    └──── void ────────────┴──── void (if amount_paid = 0)
```

---

## HearingStatus

**States:** `scheduled`, `adjourned`, `completed`, `cancelled`

| From | To | Trigger | Notes |
|------|-----|---------|-------|
| — | `scheduled` | Create / spawn from complete | **today** |
| `scheduled` | `scheduled` | Reschedule | **today** (history event) |
| `scheduled` | `completed` | `POST hearings/{id}/complete` | **today** |
| `scheduled` | `adjourned` | PATCH `status` | **today** validation allows; UI limited |
| `scheduled` | `cancelled` | PATCH | **today** |
| `adjourned` | `scheduled` | PATCH | **planned** allow re-list |
| `completed` | `scheduled` | — | **forbidden** |
| `cancelled` | `scheduled` | — | **planned** optional reopen |

**Note:** `adjourned` is not set automatically when next hearing is created on complete — only `completed` on current row.

---

## HearingPreparation

**States (planned enum):** `not_started`, `in_progress`, `ready`

| From | To | Trigger |
|------|-----|---------|
| — | `not_started` | Default on next hearing after complete |
| * | `in_progress` | Advocate updates hearing |
| * | `ready` | Advocate marks ready |
| `ready` | `in_progress` | Re-open prep **planned** |

**Today:** any string allowed; UI uses three values only.

---

## Task

**States (canonical DB):** `pending`, `in_progress`, `blocked`, `completed`, `cancelled`  
**UI aliases:** `todo` = `pending`, `done` = `completed`

| From | To | Trigger |
|------|-----|---------|
| — | `pending` | Create / hearing follow-up |
| `pending` | `in_progress` | Update status |
| `pending` | `blocked` | Update status |
| `pending` | `completed` | Update status |
| `pending` | `cancelled` | Update status |
| `in_progress` | `blocked` \| `completed` \| `cancelled` \| `pending` | Update **planned** reopen |
| `blocked` | `in_progress` \| `cancelled` | Update |
| `completed` | `pending` | — **forbidden** **planned** (reopen rare, admin only) |
| `cancelled` | `pending` | — **forbidden** **planned** |

```
 pending ──┬──► in_progress ──┬──► completed (done)
           ├──► blocked ─────┘
           └──► cancelled
```

---

## LegalDeadline (business status)

**States:** `pending`, `met`, `missed`, `cancelled`

| From | To | Trigger |
|------|-----|---------|
| — | `pending` | Create |
| `pending` | `met` | Manual update |
| `pending` | `missed` | Manual / **planned** scheduled job |
| `pending` | `cancelled` | Manual |
| `met` \| `missed` \| `cancelled` | `pending` | **forbidden** **planned** |

---

## DeadlineVerification

**States:** `unverified`, `verified`, `disputed`

| From | To | Trigger |
|------|-----|---------|
| — | `unverified` | Create default |
| `unverified` | `verified` | Staff confirms |
| `unverified` | `disputed` | Challenge |
| `verified` | `disputed` | **planned** |
| `disputed` | `verified` | Resolution **planned** |

**Orthogonal** to `LegalDeadline.status` — both may be set independently.

---

## TwoFactor enrollment (derived)

| Phase | Condition |
|-------|-----------|
| `disabled` | `two_factor_confirmed_at` null, secret null |
| `setup_pending` | secret set, `confirmed_at` null |
| `enabled` | `confirmed_at` set |
| `locked` | `two_factor_locked_until` > now (challenge only) |

| From | To | Trigger |
|------|-----|---------|
| `disabled` | `setup_pending` | `beginSetup` |
| `setup_pending` | `enabled` | `confirmSetup` |
| `setup_pending` | `disabled` | Abandon / overwrite setup **today** via new setup |
| `enabled` | `disabled` | `disable` |
| `enabled` | `enabled` | `regenerateRecoveryCodes` |
| * | `locked` | Failed challenge attempts ≥ 5 |

Chamber `require_two_factor` does not change user phase — only login flags (`two_factor_required`, `two_factor_enrollment_required`).

---

## UserStatus

**States (planned):** `active`, `suspended`, `inactive`  
**Today in data:** mostly `active`

| From | To | Trigger |
|------|-----|---------|
| — | `active` | Registration / invite |
| `active` | `suspended` | **planned** admin |
| `active` | `inactive` | **planned** |
| `suspended` | `active` | **planned** reinstate |

Distinct from `users.deleted_at` (account removal).

---

## ClientUpdate

**Planned states:** `draft`, `published`, `rejected`

| From | To | Trigger |
|------|-----|---------|
| — | `draft` | Chamber creates update (`visible_to_client=false`) **today** |
| `draft` | `published` | `approve` (`visible_to_client=true`, `approved_at`) **today** |
| `draft` | `rejected` | **planned** |
| `published` | `draft` | **forbidden** **planned** (correction = new row) |

**Backfill map:** `visible_to_client=0` → `draft`; `=1` → `published`.

---

## MatterStatus

**States (planned):** `open`, `closed`, `on_hold`  
**Today:** `open`, `closed` in seeder; free-form allowed

| From | To | Trigger |
|------|-----|---------|
| — | `open` | Create default migration |
| `open` | `closed` | Manual update |
| `open` | `on_hold` | **planned** |
| `closed` | `open` | Reopen **planned** |
| * | archived (`deleted_at`) | `archive` endpoint — parallel track |

---

## FeeAgreement

**States (planned):** `active`, `suspended`, `completed`, `terminated`

| From | To | Trigger |
|------|-----|---------|
| — | `active` | Create default **today** |
| `active` | `suspended` | **planned** |
| `active` | `completed` | **planned** matter ended |
| * | `terminated` | Soft delete / explicit end **today** delete only |

---

## GeneratedDocument

**States:** `draft` (**today** only writer)

| From | To | Trigger |
|------|-----|---------|
| — | `draft` | Generate from template **today** |
| `draft` | `final` | **planned** user confirms / exports PDF |
| `final` | `superseded` | **planned** new generation replaces |

---

## Invitation

**States:** `pending`, `accepted`, `expired`, `revoked`  
**Today:** instant `pending` → `accepted` on store

| From | To | Trigger |
|------|-----|---------|
| — | `pending` | Create invitation **today** |
| `pending` | `accepted` | Token accept **planned**; auto **today** |
| `pending` | `expired` | Cron past `expires_at` **planned** |
| `pending` | `revoked` | Admin **planned** |

---

## ConflictCheck (if implementing persistence)

**Table states:** `pending`, `cleared`, `flagged`, `waived` (default migration `pending`)

| From | To | Trigger |
|------|-----|---------|
| — | `pending` | Matter intake starts check **planned** |
| `pending` | `cleared` | Responsible lawyer approves **planned** |
| `pending` | `flagged` | Matches found, unresolved **planned** |
| `flagged` | `cleared` \| `waived` | Decision recorded **planned** |

**Today:** no transitions — search endpoint only.

---

## CauseListEntry match_status (related)

**States:** `unmatched`, `matched` — **today** in `CauseListEntryController`

| From | To | Trigger |
|------|-----|---------|
| `unmatched` | `matched` | Auto or manual match |
| `matched` | `unmatched` | **not implemented** |

Optional future inclusion in same architecture pattern.

---

*Implementation should encode each “forbidden” edge in the corresponding `*TransitionService::assertTransition` method.*