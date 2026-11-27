# Hearing Readiness Rules

## Preparation lifecycle (canonical)

| State | Meaning |
|-------|---------|
| `not_started` | No meaningful prep work recorded |
| `in_progress` | Checklist/tasks underway |
| `ready` | Authorized advocate confirmed readiness |

Transitions (enforced by `HearingTransitionService`):

- `not_started` → `in_progress`
- `in_progress` → `ready` | `not_started`
- `ready` → `in_progress` | `not_started`

Preparation status is **independent** of hearing outcome status (`scheduled` / `completed` / `adjourned` / `cancelled`).

## Confirm Ready gates

`HearingPreparationService::confirmReady` allows Ready only when:

1. At least one required checklist item exists.
2. Every required item has `status=completed`.
3. Caller is authorized to update the hearing (`hearings.update` + matter/chamber access).

Completing all items alone does **not** set Ready. Calendar date arrival does **not** set Ready. Recording a hearing outcome does **not** auto-complete preparation.

## Progress indicator

UI/API progress (`required_completed` / `required_total`, percent, overdue tasks) is a **workspace aid**, not a legal readiness score or court certification.

## Reopen

Any authorized reopen (explicit reopen, or checklist change after Ready) clears `preparation_confirmed_at` / `preparation_confirmed_by` and returns status to `in_progress`. Completed item rows remain for audit.

## Reschedule

Rescheduling a hearing preserves preparation items and completion history on the same hearing record. New hearings created after adjournment start at `not_started` with a fresh checklist when instantiated.

## Documents

Infected/quarantined documents cannot be linked into preparation. Download/preview still respect chamber scan gates.
