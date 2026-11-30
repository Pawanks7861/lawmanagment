# State Machine Migration Plan (Additive)

**Objective:** Introduce enums and transition services **without breaking** existing string columns, API payloads, or production data.

**Constraints:**

- Keep columns as `VARCHAR` (no DB enum types in MySQL).
- No destructive data migrations.
- Backward-compatible API field names (`status`, `scan_status`, etc.).
- Application logic changes rolled out **after** this audit doc; this plan is sequencing only.

---

## Phase 0 — Documentation & baseline (complete)

- `STATE_MACHINE_AUDIT.md`
- `STATE_MACHINE_ARCHITECTURE.md`
- `STATE_MACHINE_TRANSITIONS.md`
- Optional DB sampling queries from audit doc on staging/production.

---

## Phase 1 — Shared infrastructure (code-only)

| Step | Action |
|------|--------|
| 1.1 | Add `App\Domain\Shared\Exceptions\InvalidStatusTransitionException` |
| 1.2 | Add `TransitionContext` value object (`userId`, `reason`, `meta`) |
| 1.3 | Register 422 JSON shape for invalid transitions |
| 1.4 | PHPUnit helper: `assertTransitionAllowed($service, $from, $to)` |

**Migrations:** none.

---

## Phase 2 — DocumentScan enum (low risk, constants exist)

| Step | Action |
|------|--------|
| 2.1 | Create backed enum `DocumentScanStatus` under `App\Domain\Document\Enums` with same string values as `App\Support\DocumentScanStatus` |
| 2.2 | Deprecate support class → delegate to enum or alias `const` to enum cases |
| 2.3 | Add Eloquent casts on `Document`, `DocumentVersion` |
| 2.4 | Introduce `DocumentScanTransitionService`; refactor `ScanDocumentJob` + `DocumentController::rescan` to use it |
| 2.5 | Tests: extend `DocumentMalwareScanTest` with forbidden transition cases |

**Migrations:** none (column already exists).

**Rollback:** revert service calls; casts optional.

---

## Phase 3 — Task status normalization

| Step | Action |
|------|--------|
| 3.1 | Add `TaskStatus` enum + `TaskTransitionService` |
| 3.2 | Replace direct `$task->update(['status' => ...])` in `TaskController` |
| 3.3 | **Data backfill (optional):** `UPDATE tasks SET status='pending' WHERE status IN ('todo','Todo');` same for `done`→`completed` *if any rogue rows exist* (*run only after SELECT*) |
| 3.4 | Frontend: extend kanban columns for `blocked` / `cancelled` OR document as hidden states |
| 3.5 | Keep `resources/frontend/src/lib/api/tasks.ts` adapter until Phase 3b UI vocabulary alignment |

**Migrations:**

```php
// Optional hygiene migration — only after SELECT confirms aliases in DB
Schema::table('tasks', function (Blueprint $table) {
    // no column change
});
// data migration class: NormalizeTaskStatusAliases
```

**API compatibility:** unchanged JSON values (`pending`, not `todo`).

---

## Phase 4 — Invoice & hearing

| Step | Action |
|------|--------|
| 4.1 | `InvoiceStatus` enum + `InvoiceTransitionService` — wrap finalize/void/payment refresh |
| 4.2 | `HearingStatus` / `HearingPreparationStatus` enums + `HearingTransitionService` |
| 4.3 | Fix hearing complete UI sending `preparation_status` without persistence (product fix bundled here) |
| 4.4 | Constrain `preparation_status` in Form Request via `Rule::enum` |

**Migrations:** none.

---

## Phase 5 — Legal deadlines

| Step | Action |
|------|--------|
| 5.1 | Enums for `status` and `verification_status` |
| 5.2 | `LegalDeadlineTransitionService` with two axes |

**Migrations:** none.

---

## Phase 6 — ClientUpdate status column (additive)

| Step | Action |
|------|--------|
| 6.1 | Migration: add `client_updates.status` string, default `draft`, index optional |
| 6.2 | Backfill: |

```sql
UPDATE client_updates SET status = 'published' WHERE visible_to_client = 1;
UPDATE client_updates SET status = 'draft' WHERE visible_to_client = 0 OR visible_to_client IS NULL;
```

| 6.3 | `ClientUpdateTransitionService::publish` sets `status`, `visible_to_client`, `approved_at`, `approved_by` |
| 6.4 | API: expose `status`; keep `visible_to_client` for **at least one release** (dual write) |
| 6.5 | Portal filter: prefer `status = published` with fallback to boolean |
| 6.6 | Deprecation: stop reading `visible_to_client` in N+2 release (**planned**) |

**Rollback:** drop column if empty project; else ignore column in code.

---

## Phase 7 — Classification enums (validation-only)

Loose transitions; mainly `Rule::enum` on requests:

| Domain | Column |
|--------|--------|
| Client | `onboarding_status` |
| Matter | `status` |
| Fee agreement | `status` |
| User | `status` |
| Physical file | `status` |
| Generated document | `status` |

**Migrations:** none; optional data cleanup scripts for unknown strings.

---

## Phase 8 — Invitation & ConflictCheck (feature-dependent)

| Step | Action |
|------|--------|
| 8.1 | Real invitation token acceptance endpoint |
| 8.2 | `InvitationStatus` enum + transitions `pending` → `accepted` / `expired` |
| 8.3 | Persist `conflict_checks` rows on matter create; `ConflictCheckTransitionService` |

**Migrations:** may add `expires_at` indexes; no change to `status` column type.

---

## TwoFactor — no schema migration

Derive `TwoFactorEnrollmentPhase` in service layer; optional generated column **not recommended** initially.

Add migration only if reporting needs index on enrollment:

```php
$table->string('two_factor_phase')->nullable()->after('two_factor_confirmed_at');
// backfill via artisan command from existing columns
```

---

## Testing gates per phase

| Phase | Gate |
|-------|------|
| 2 | `php artisan test --filter=DocumentMalware` |
| 3 | Task feature + e2e `task.spec.ts` |
| 4 | `InvoiceCalculationTest`, `HearingOperationsTest`, `invoice.spec.ts`, `hearing.spec.ts` |
| 6 | Portal isolation tests |

Use PHP 8.3 binary for artisan if default CLI differs:

```powershell
& "C:\path\to\php8.3.exe" artisan test
```

---

## Deployment notes

1. Deploy code with casts + services **before** running optional data backfills.
2. Run backfills in maintenance window or online (single-table updates).
3. Monitor logs for `InvalidStatusTransitionException` after rollout.
4. Queue workers must run for document scan transitions (`ScanDocumentJob`).

---

## What we explicitly avoid

| Avoid | Reason |
|-------|--------|
| `ALTER COLUMN` to MySQL ENUM type | Harder rollback, Laravel prefers string + PHP enum |
| Removing `visible_to_client` immediately | Breaks portal queries until clients upgrade |
| Renaming API status values | Breaks SPA without coordinated release |
| Forcing `todo`/`done` in database | Frontend adapter is the correct boundary today |

---

## Success criteria

- Single write path per lifecycle field via transition service.
- PHPUnit coverage for all **forbidden** edges in `STATE_MACHINE_TRANSITIONS.md` for P0/P1 domains.
- No increase in invalid status strings in DB sampling queries post Phase 7.
- Task list/kanban shows consistent counts for `blocked` tasks after Phase 3.

---

*This plan preserves additive schema evolution aligned with `docs/DEPLOYMENT.md` and existing Phase 5 malware/2FA work.*