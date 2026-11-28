const STATUS_LABELS: Record<string, string> = {
  pending: "To Do",
  completed: "Done",
  in_progress: "In progress",
  blocked: "Blocked",
  cancelled: "Cancelled",
  pending_review: "Pending review",
  partially_paid: "Partially paid",
  scan_failed: "Scan failed",
  on_hold: "On hold",
  potential_conflict: "Potential conflict",
  conflict_confirmed: "Conflict confirmed",
};

export function statusDisplayLabel(status?: string | null): string {
  if (!status) return "—";
  const key = status.toLowerCase();
  if (STATUS_LABELS[key]) return STATUS_LABELS[key];
  return key.replace(/_/g, " ");
}