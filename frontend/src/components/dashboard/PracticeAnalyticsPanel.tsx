"use client";

import { useQuery } from "@tanstack/react-query";
import Link from "next/link";
import { useState } from "react";
import { fetchPracticeAnalytics } from "@/lib/api/analytics";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Skeleton } from "@/components/ui/skeleton";

function MetricLink({
  label,
  value,
  href,
}: {
  label: string;
  value: string | number;
  href: string;
}) {
  return (
    <Link
      href={href}
      className="rounded-lg border border-border bg-warm-secondary/30 p-3 transition hover:border-antique-gold/40"
    >
      <p className="text-xs text-muted">{label}</p>
      <p className="mt-1 text-xl font-semibold tabular-nums text-heading">{value}</p>
    </Link>
  );
}

export function PracticeAnalyticsPanel() {
  const [dateFrom, setDateFrom] = useState("");
  const [dateTo, setDateTo] = useState("");

  const { data, isLoading } = useQuery({
    queryKey: ["practice-analytics", dateFrom, dateTo],
    queryFn: () =>
      fetchPracticeAnalytics({
        date_from: dateFrom || undefined,
        date_to: dateTo || undefined,
      }),
  });

  return (
    <Card>
      <CardHeader className="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
          <CardTitle className="text-base">Practice analytics</CardTitle>
          <p className="text-xs text-muted mt-1">Server-side aggregates with chamber isolation.</p>
        </div>
        <div className="grid grid-cols-2 gap-2">
          <div className="space-y-1">
            <Label htmlFor="analytics-from" className="text-xs">
              From
            </Label>
            <Input
              id="analytics-from"
              type="date"
              value={dateFrom}
              onChange={(e) => setDateFrom(e.target.value)}
              className="h-9"
            />
          </div>
          <div className="space-y-1">
            <Label htmlFor="analytics-to" className="text-xs">
              To
            </Label>
            <Input
              id="analytics-to"
              type="date"
              value={dateTo}
              onChange={(e) => setDateTo(e.target.value)}
              className="h-9"
            />
          </div>
        </div>
      </CardHeader>
      <CardContent className="space-y-5">
        {isLoading || !data ? (
          <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            {Array.from({ length: 8 }).map((_, i) => (
              <Skeleton key={i} className="h-16 rounded-lg" />
            ))}
          </div>
        ) : (
          <>
            <div>
              <p className="mb-2 text-xs font-medium uppercase tracking-wide text-muted">Matters</p>
              <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <MetricLink label="Total matters" value={data.matters.total} href="/matters" />
                <MetricLink label="Active" value={data.matters.active} href="/matters?status=open" />
                <MetricLink label="Closed" value={data.matters.closed} href="/matters?status=closed" />
                <MetricLink
                  label="No recent activity"
                  value={data.matters.inactive_30d}
                  href={data.links.inactive_matters}
                />
              </div>
            </div>

            <div>
              <p className="mb-2 text-xs font-medium uppercase tracking-wide text-muted">
                Court operations
              </p>
              <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                <MetricLink
                  label="Today's hearings"
                  value={data.court_operations.todays_hearings}
                  href={data.links.todays_hearings}
                />
                <MetricLink
                  label="Upcoming"
                  value={data.court_operations.upcoming_hearings}
                  href="/hearings"
                />
                <MetricLink
                  label="Need preparation"
                  value={data.court_operations.hearings_requiring_preparation}
                  href={data.links.prep}
                />
                <MetricLink
                  label="Overdue follow-ups"
                  value={data.court_operations.overdue_hearing_follow_ups}
                  href={data.links.overdue_tasks}
                />
                <MetricLink
                  label="Updates pending"
                  value={data.court_operations.court_updates_pending}
                  href={data.links.court_updates}
                />
                <MetricLink
                  label="Legal deadlines"
                  value={data.court_operations.pending_legal_deadlines}
                  href="/deadlines"
                />
              </div>
            </div>

            <div>
              <p className="mb-2 text-xs font-medium uppercase tracking-wide text-muted">Team & finance</p>
              <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <MetricLink
                  label="Overdue tasks"
                  value={data.team_workload.overdue_tasks}
                  href={data.links.overdue_tasks}
                />
                <MetricLink
                  label="Doc reviews"
                  value={data.team_workload.pending_document_reviews}
                  href="/documents"
                />
                <MetricLink
                  label="Outstanding fees"
                  value={`₹${Number(data.financial.outstanding_fees || 0).toLocaleString("en-IN")}`}
                  href={data.links.outstanding}
                />
                <MetricLink
                  label="Overdue invoices"
                  value={data.financial.overdue_invoices}
                  href={data.links.invoices}
                />
              </div>
              <p className="mt-2 text-[11px] text-muted">{data.financial.disclaimer}</p>
            </div>
          </>
        )}
      </CardContent>
    </Card>
  );
}
