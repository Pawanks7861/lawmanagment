# Database Schema — Advocate Suite

MySQL 8+, `utf8mb4`. Tenant-owned tables include `chamber_id` with foreign keys and indexes. Soft deletes used where operationally appropriate; financial and legal history records are preserved (prefer archive/void over hard delete).

## Authentication & organization

- `users` — extended with designation, phone, avatar, `is_platform_admin`, 2FA fields, `current_chamber_id`, status
- `chambers`, `chamber_branches`, `chamber_members`, `chamber_settings`
- `user_invitations`
- Spatie: `roles`, `permissions`, `role_has_permissions`, `model_has_roles`, `model_has_permissions`
- Sanctum personal access tokens table (SPA primarily uses cookies)
- Laravel `sessions`, `jobs`, `cache`, password reset tokens

## Clients & matters

- `clients`, `client_contacts` (if used), `parties`
- `matter_categories`, `matters`
- `matter_clients`, `matter_parties`, `matter_assignments`, `matter_notes`, `matter_events`
- `conflict_checks` (audit of review actions where stored)

## Court cases & hearings

- `courts`, `court_complexes`
- `court_cases`, `court_case_parties`, `case_relations`
- `hearings`, `hearing_assignments`, `hearing_outcomes`, hearing history tables as migrated
- `cause_lists`, `cause_list_entries`
- `court_orders`

## Tasks & deadlines

- `tasks`, `task_checklists`, `task_comments`, `task_attachments`
- `legal_deadlines` — basis, source, verification_status (no authoritative auto limitation engine)

## Documents

- `documents`, `document_versions`, `document_shares`
- `document_templates`, `generated_documents`
- `physical_files`, `physical_file_movements`
- Files on private disk: `storage/app/private/chambers/{id}/...`

## Finance

- `fee_agreements`, `fee_entries`
- `invoices`, `invoice_items`
- `payments`, `payment_allocations`
- `matter_expenses`, `financial_adjustments`
- Money columns: `decimal(15,2)` (INR)

## Communication & system

- `client_messages`, `client_updates`
- `app_notifications` (and/or Laravel notifications)
- `activity_logs`, `audit_logs`
- `integration_connections`, `external_sync_runs`, `external_source_records`

## Conventions

- Indexes on foreign keys, search fields (`client_number`, `matter_number`, CNR, dates)
- Unique constraints scoped by chamber where required
- Timezone display default: Asia/Kolkata (`APP_TIMEZONE`)
- Composite uniqueness for case numbers is **per court/chamber**, not global

For exact columns, inspect `backend/database/migrations/`.
