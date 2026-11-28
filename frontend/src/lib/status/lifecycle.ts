/** Canonical lifecycle strings aligned with backend enums. */

export type TaskStatus =
  | "pending"
  | "in_progress"
  | "blocked"
  | "completed"
  | "cancelled";

export type HearingStatus = "scheduled" | "adjourned" | "completed" | "cancelled";

export type HearingPreparationStatus = "not_started" | "in_progress" | "ready";

export type InvoiceStatus =
  | "draft"
  | "finalized"
  | "partially_paid"
  | "paid"
  | "void";

export type DocumentScanStatus =
  | "pending"
  | "scanning"
  | "clean"
  | "infected"
  | "scan_failed"
  | "skipped";

export type MatterStatus = "open" | "on_hold" | "closed";

export type FeeAgreementStatus = "draft" | "active" | "completed" | "terminated";

export type GeneratedDocumentStatus =
  | "draft"
  | "pending_review"
  | "approved"
  | "published"
  | "archived";

export type InvitationStatus = "pending" | "accepted" | "revoked" | "expired";

export type ConflictCheckStatus =
  | "pending_review"
  | "potential_conflict"
  | "cleared"
  | "conflict_confirmed"
  | "resolved";

export type ClientUpdateStatus =
  | "draft"
  | "pending_review"
  | "approved"
  | "published"
  | "rejected";

export type LegalDeadlineStatus = "pending" | "met" | "missed" | "cancelled";