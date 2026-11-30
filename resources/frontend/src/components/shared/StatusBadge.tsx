import { Badge } from "@/components/ui/badge";
import { statusDisplayLabel } from "@/lib/status/labels";
import { cn } from "@/lib/utils";

const statusMap: Record<string, { label?: string; variant: "success" | "warning" | "danger" | "muted" | "secondary" | "outline" }> = {
  active: { variant: "success" },
  open: { variant: "success" },
  completed: { variant: "success" },
  blocked: { variant: "danger", label: "Blocked" },
  pending: { variant: "warning" },
  pending_review: { variant: "warning" },
  on_hold: { variant: "warning" },
  scanning: { variant: "warning", label: "Scanning" },
  clean: { variant: "success", label: "Clean" },
  infected: { variant: "danger", label: "Infected" },
  scan_failed: { variant: "danger", label: "Scan failed" },
  skipped: { variant: "muted", label: "Scan skipped" },
  inactive: { variant: "muted" },
  closed: { variant: "muted" },
  archived: { variant: "muted" },
  urgent: { variant: "danger" },
  high: { variant: "warning" },
  normal: { variant: "secondary" },
  low: { variant: "outline" },
};

interface StatusBadgeProps {
  status: string;
  className?: string;
  /** Use `scan` so document scan `pending` reads “Scan pending” instead of task “To Do”. */
  kind?: "scan" | "default";
}

export function StatusBadge({ status, className, kind = "default" }: StatusBadgeProps) {
  const key = status?.toLowerCase() ?? "";
  const mapped = statusMap[key] ?? { variant: "outline" as const };
  const scanPending = kind === "scan" && key === "pending";
  const label = scanPending
    ? "Scan pending"
    : mapped.label ?? statusDisplayLabel(status);

  return (
    <Badge
      variant={mapped.variant}
      className={cn("capitalize font-medium", className)}
    >
      {label}
    </Badge>
  );
}