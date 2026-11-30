import Link from "next/link";
import { Badge } from "@/components/ui/badge";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import type { HearingItem } from "@/types/dashboard";
import { format, parseISO } from "date-fns";

const statusVariant: Record<
  HearingItem["status"],
  "success" | "warning" | "danger"
> = {
  confirmed: "success",
  pending: "warning",
  urgent: "danger",
};

export function UpcomingHearings({ hearings }: { hearings: HearingItem[] }) {
  return (
    <Card className="h-full">
      <CardHeader className="flex flex-row items-center justify-between">
        <CardTitle className="text-base">Upcoming Hearings</CardTitle>
        <Link
          href="/hearings"
          className="text-xs font-medium text-antique-gold hover:underline"
        >
          View all
        </Link>
      </CardHeader>
      <CardContent className="space-y-4">
        {hearings.slice(0, 4).map((h) => (
          <div
            key={h.id}
            className="flex gap-3 border-b border-border pb-4 last:border-0 last:pb-0"
          >
            <div className="flex h-12 w-12 shrink-0 flex-col items-center justify-center rounded-lg bg-warm-secondary text-center">
              <span className="text-[10px] uppercase text-muted">
                {format(parseISO(h.date), "MMM")}
              </span>
              <span className="text-sm font-semibold text-heading">
                {format(parseISO(h.date), "d")}
              </span>
            </div>
            <div className="min-w-0 flex-1">
              <div className="flex flex-wrap items-center gap-2">
                <p className="truncate text-sm font-medium text-heading">
                  {h.title}
                </p>
                <Badge variant={statusVariant[h.status]} className="capitalize">
                  {h.status}
                </Badge>
              </div>
              <p className="mt-0.5 text-xs text-muted">{h.court}</p>
              <p className="text-xs text-muted">{h.time}</p>
            </div>
          </div>
        ))}
      </CardContent>
    </Card>
  );
}