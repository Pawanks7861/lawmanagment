# State Machine Architecture — Planned Approach

**Goal:** Formalize lifecycles in Advocate Suite using **PHP 8.3 backed enums** and **small domain transition services** — no third-party state-machine package, no workflow engine.

**Principles:**

1. **Strings stay in the database** (additive migrations only). Enums cast at the Eloquent layer.
2. **All mutations of lifecycle fields go through a transition service** for a given aggregate root (one service per domain, not one god class).
3. **Controllers stay thin:** validate input → authorize → call transition service → return resource.
4. **Invalid transitions throw domain exceptions** mapped to HTTP 422 by Laravel’s handler.
5. **Side effects** (history rows, notifications, jobs) live inside the transition service or dispatched events from it.
6. **Frontend keeps display aliases** (e.g. task todo/done) at the API adapter layer until UI adopts backend vocabulary.

---

## Layer diagram

```
HTTP Request
    → Form Request / validate (allowed target state or transition name)
    → Policy (role + chamber + current state guards)
    → Domain\*TransitionService
         → read current enum from model
         → assert allowed edge
         → DB::transaction { update columns, audit/history, dispatch jobs }
    → API Resource (expose string value)
```

---

## Enum placement and naming

| Planned enum | Namespace | DB column(s) |
|--------------|-----------|----------------|
| `DocumentScanStatus` | `App\Domain\Document\Enums\` | `documents.scan_status`, `document_versions.scan_status` |
| `InvoiceStatus` | `App\Domain\Finance\Enums\` | `invoices.status` |
| `HearingStatus` | `App\Domain\Hearing\Enums\` | `hearings.status` |
| `HearingPreparationStatus` | `App\Domain\Hearing\Enums\` | `hearings.preparation_status` |
| `TaskStatus` | `App\Domain\Task\Enums\` | `tasks.status` |
| `LegalDeadlineStatus` | `App\Domain\Deadline\Enums\` | `legal_deadlines.status` |
| `DeadlineVerificationStatus` | `App\Domain\Deadline\Enums\` | `legal_deadlines.verification_status` |
| `ClientUpdateStatus` | `App\Domain\Portal\Enums\` | `client_updates.status` (new) |
| `UserAccountStatus` | `App\Domain\Auth\Enums\` | `users.status` |
| `ClientOnboardingStatus` | `App\Domain\Client\Enums\` | `clients.onboarding_status` |
| `MatterStatus` | `App\Domain\Matter\Enums\` | `matters.status` |
| `FeeAgreementStatus` | `App\Domain\Finance\Enums\` | `fee_agreements.status` |
| `GeneratedDocumentStatus` | `App\Domain\Document\Enums\` | `generated_documents.status` |
| `InvitationStatus` | `App\Domain\Team\Enums\` | `user_invitations.status` |
| `ConflictCheckStatus` | `App\Domain\Client\Enums\` | `conflict_checks.status` |
| `TwoFactorEnrollmentPhase` | `App\Domain\Auth\Enums\` | *derived* from user 2FA columns |

**Migration from support class:** Existing `App\Support\DocumentScanStatus` becomes an alias or is replaced by the enum; const values unchanged for compatibility.

### Enum implementation pattern

```php
namespace App\Domain\Task\Enums;

enum TaskStatus: string
{
    case Pending = 'pending';
    case InProgress = 'in_progress';
    case Blocked = 'blocked';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

  public function canTransitionTo(self $target): bool
  {
    // or delegate to TransitionService::allowed()
  }
}
```

Model cast:

```php
protected function casts(): array
{
    return ['status' => TaskStatus::class];
}
```

API resources continue to emit `$model->status->value` (or `(string) $model->status`).

---

## Transition service pattern

**One class per aggregate**, e.g. `App\Domain\Task\Services\TaskTransitionService`.

Responsibilities:

- `transition(Task $task, TaskStatus $to, TransitionContext $ctx): Task`
- Optional named methods: `complete()`, `cancel()`, `reopen()` that map to enum targets
- Private `assertTransition(TaskStatus $from, TaskStatus $to): void` using a static map (see `STATE_MACHINE_TRANSITIONS.md`)
- Emit `TaskStatusChanged` domain event when audit is needed

**Context object** carries `userId`, `reason`, `metadata` — avoids proliferating method parameters.

**Invalid transition:**

```php
throw new InvalidStatusTransitionException(
    from: $from,
    to: $to,
    aggregate: 'task',
);
```

Register in `bootstrap/app.php` exception rendering → 422 JSON with `code: invalid_status_transition`.

---

## Where logic moves from today

| Current location | After refactor |
|------------------|----------------|
| `InvoiceService::finalize` / `void` / `refreshOutstanding` status writes | `InvoiceTransitionService` + keep calculation in `InvoiceService` |
| `HearingService::complete` status = completed | `HearingTransitionService::complete` |
| `TaskController::updateStatus` direct update | `TaskTransitionService` |
| `ScanDocumentJob` scan_status updates | `DocumentScanTransitionService::applyScanResult` |
| `ClientUpdateController::approve` | `ClientUpdateTransitionService::publish` |
| `InvitationController` status updates | `InvitationTransitionService` (when flow is real) |

**Not moved:** Spatie roles, chamber middleware, malware download policy (stays in `DocumentMalwareService` + `DocumentPolicy`).

---

## Policies and transitions

- **Policy** answers “may this user attempt this transition?” (permission + chamber + sometimes current state).
- **Transition service** answers “is this edge legal?” regardless of user.

Example: `InvoicePolicy::update` requires `draft` — complements `InvoiceTransitionService` which only allows line-item edits in `Draft`.

---

## Frontend alignment

1. **TypeScript unions** generated manually from enum cases (or OpenAPI later).
2. **Keep `tasks.ts` adapter** until UI adopts `pending`/`completed` labels; optionally add `blocked` / `cancelled` to kanban.
3. **StatusBadge:** register variants from a single `statusThemes.ts` map keyed by backend values.
4. **No client-side transition enforcement** beyond UX — server is source of truth.

---

## Events and audit

| Domain | Existing audit | Plan |
|--------|----------------|------|
| Hearing | `hearing_histories` | Transition service writes history on status/preparation change |
| Matter | `matter_events` | Optional on `MatterStatus` change |
| Invoice | `void_reason`, timestamps | Transition service sets `voided_at` / `finalized_at` |
| Document scan | None | Log to `audit_logs` on infected / quarantine override |
| Client update | `approved_at` | Status column + transition log |

---

## Testing strategy

- **Unit tests:** transition map tables — every allowed edge once; assert forbidden edges throw.
- **Feature tests:** HTTP endpoints still pass; swap direct `update(['status' => ...])` in tests for transition calls where applicable.
- **Regression:** existing `DocumentMalwareScanTest`, `InvoiceCalculationTest`, `TaskAssignmentTest`.

---

## Rollout order

1. DocumentScan + Task (highest mismatch / traffic)
2. Invoice + Hearing
3. Legal deadlines (dual axis)
4. ClientUpdate status column + portal
5. Invitation, ConflictCheck, GeneratedDocument finalize
6. User/Matter/Client classification enums (validation only, loose transitions)

---

## Non-goals

- No state machine DSL or external package (Symfony Workflow, etc.).
- No event sourcing.
- No automatic hearing→task status coupling.
- No DB CHECK constraints in phase 1 (string column flexibility preserved).

---

## File layout (target)

```
backend/app/Domain/
  Document/
    Enums/DocumentScanStatus.php
    Services/DocumentScanTransitionService.php
  Task/
    Enums/TaskStatus.php
    Services/TaskTransitionService.php
    Exceptions/InvalidStatusTransitionException.php
  ...
```

Shared exception and `TransitionContext` under `App\Domain\Shared\`.

---

*See `STATE_MACHINE_TRANSITIONS.md` for per-domain edges and `STATE_MACHINE_MIGRATION_PLAN.md` for phased DB changes.*