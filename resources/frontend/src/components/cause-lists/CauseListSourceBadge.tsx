import { Badge } from "@/components/ui/badge";
import type { CauseListSource } from "@/types/api";

const labels: Record<CauseListSource, string> = {
  manual: "Manual",
  imported: "Imported",
  unverified: "Unverified",
};

const variants: Record<
  CauseListSource,
  "secondary" | "success" | "warning" | "outline"
> = {
  manual: "secondary",
  imported: "success",
  unverified: "warning",
};

export function CauseListSourceBadge({ source }: { source: CauseListSource }) {
  const key = (source?.toLowerCase() ?? "manual") as CauseListSource;
  return (
    <Badge variant={variants[key] ?? "outline"} className="font-medium">
      {labels[key] ?? source}
    </Badge>
  );
}