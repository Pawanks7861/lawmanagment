import { TrendingDown, TrendingUp } from "lucide-react";
import { Card, CardContent } from "@/components/ui/card";
import { cn } from "@/lib/utils";
import type { StatItem } from "@/types/dashboard";

const iconMap: Record<string, string> = {
  clients: "👥",
  matters: "⚖️",
  hearings: "📅",
  tasks: "✓",
  fees: "₹",
};

export function StatCard({ stat }: { stat: StatItem }) {
  return (
    <Card className="border-border shadow-sm">
      <CardContent className="p-5">
        <div className="flex items-start justify-between gap-2">
          <p className="text-sm text-muted">{stat.label}</p>
          <span className="flex h-8 w-8 items-center justify-center rounded-lg bg-warm-secondary text-sm">
            {iconMap[stat.key] ?? "•"}
          </span>
        </div>
        <p className="mt-3 text-2xl font-semibold text-heading tabular-nums">
          {typeof stat.value === "number"
            ? stat.value.toLocaleString("en-IN")
            : stat.value}
        </p>
        <div className="mt-2 flex items-center gap-1 text-xs text-muted">
          {stat.trend === "up" ? (
            <TrendingUp className="h-3.5 w-3.5 text-emerald-600" />
          ) : stat.trend === "down" ? (
            <TrendingDown className="h-3.5 w-3.5 text-amber-600" />
          ) : null}
          <span
            className={cn(
              stat.trend === "up" && "text-emerald-700",
              stat.trend === "down" && "text-amber-700"
            )}
          >
            {stat.change}
          </span>
        </div>
      </CardContent>
    </Card>
  );
}

export function StatCardSkeleton() {
  return (
    <Card>
      <CardContent className="p-5 space-y-3">
        <div className="h-4 w-24 rounded bg-warm-secondary animate-pulse" />
        <div className="h-8 w-16 rounded bg-warm-secondary animate-pulse" />
        <div className="h-3 w-20 rounded bg-warm-secondary animate-pulse" />
      </CardContent>
    </Card>
  );
}