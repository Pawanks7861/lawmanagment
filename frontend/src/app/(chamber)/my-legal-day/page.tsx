"use client";

import { useQuery } from "@tanstack/react-query";
import Link from "next/link";
import { useMemo, useState } from "react";
import { PageHeader } from "@/components/layout/PageHeader";
import { EmptyState } from "@/components/shared/EmptyState";
import { LoadingSkeleton } from "@/components/shared/LoadingSkeleton";
import { StatusBadge } from "@/components/shared/StatusBadge";
import { fetchMyLegalDay } from "@/lib/api/hearing-prep";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from "@/components/ui/select";

export default function MyLegalDayPage() {
  const [range, setRange] = useState("today");
  const [teamView, setTeamView] = useState(false);

  const { data, isLoading } = useQuery({
    queryKey: ["my-legal-day", range, teamView],
    queryFn: () => fetchMyLegalDay({ range, team_view: teamView || undefined }),
  });

  const greeting = useMemo(() => {
    const hour = new Date().getHours();
    const part = hour < 12 ? "Good Morning" : hour < 17 ? "Good Afternoon" : "Good Evening";
    return `${part}, Adv. ${data?.greeting.name ?? "…"}`;
  }, [data?.greeting.name]);

  if (isLoading) return <LoadingSkeleton rows={8} />;

  return (
    <div className="space-y-6">
      <PageHeader
        title={greeting}
        description={data?.greeting.message ?? "Your court schedule and pending legal work for today."}
        action={
          <div className="flex flex-wrap gap-2">
            <Select value={range} onValueChange={setRange}>
              <SelectTrigger className="w-[140px] bg-card">
                <SelectValue />
              </SelectTrigger>
              <SelectContent>
                <SelectItem value="today">Today</SelectItem>
                <SelectItem value="tomorrow">Tomorrow</SelectItem>
                <SelectItem value="week">This Week</SelectItem>
              </SelectContent>
            </Select>
            <Button
              size="sm"
              variant={teamView ? "default" : "outline"}
              className={teamView ? "bg-antique-gold text-white hover:bg-hover-gold" : ""}
              onClick={() => setTeamView((v) => !v)}
            >
              {teamView ? "Team view" : "My workload"}
            </Button>
          </div>
        }
      />

      <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
        <StatCard label="Today's Hearings" value={data?.cards.todays_hearings ?? 0} href="/hearings/diary" />
        <StatCard
          label="Requiring Preparation"
          value={data?.cards.hearings_requiring_preparation ?? 0}
          href="/hearings?preparation_status=in_progress"
        />
        <StatCard label="Filing Deadlines" value={data?.cards.pending_filing_deadlines ?? 0} href="/deadlines" />
        <StatCard label="My Pending Tasks" value={data?.cards.my_pending_tasks ?? 0} href="/tasks" />
        <StatCard
          label="Docs Pending Review"
          value={data?.cards.documents_pending_review ?? 0}
          href="/documents"
        />
      </div>

      <Card className="lg:hidden">
        <CardHeader>
          <CardTitle className="text-base">Quick actions</CardTitle>
        </CardHeader>
        <CardContent className="grid grid-cols-2 gap-2">
          {[
            { href: "/hearings/diary", label: "Court diary" },
            { href: "/hearings/new", label: "Schedule hearing" },
            { href: "/tasks/new", label: "Create task" },
            { href: "/documents", label: "Upload document" },
            { href: "/clients/new", label: "Add client" },
            { href: "/fees/invoices/new", label: "Create invoice" },
          ].map((a) => (
            <Button key={a.href} asChild variant="outline" size="sm" className="justify-start">
              <Link href={a.href}>{a.label}</Link>
            </Button>
          ))}
        </CardContent>
      </Card>

      <Card>
        <CardHeader className="flex flex-row items-center justify-between gap-2">
          <CardTitle className="text-base">Court schedule</CardTitle>
          <Button asChild size="sm" variant="outline" className="hidden sm:inline-flex">
            <Link href="/hearings/diary">Open diary</Link>
          </Button>
        </CardHeader>
        <CardContent>
          {(data?.todays_schedule ?? []).length ? (
            <>
              <div className="space-y-3 md:hidden">
                {(data?.todays_schedule ?? []).map((h) => (
                  <div key={h.id} className="rounded-lg border border-border p-3">
                    <div className="flex items-start justify-between gap-2">
                      <div>
                        <p className="font-medium text-heading">
                          {h.court_case?.case_number ?? h.matter?.matter_number ?? "Hearing"}
                        </p>
                        <p className="text-xs text-muted line-clamp-2">{h.court_case?.title ?? h.title}</p>
                      </div>
                      <StatusBadge status={h.preparation_status ?? "not_started"} />
                    </div>
                    <p className="mt-2 text-xs text-muted">
                      {h.hearing_time || h.approximate_time || "—"} · {h.court?.name ?? "—"}
                      {h.item_number ? ` · Item ${h.item_number}` : ""}
                    </p>
                    <div className="mt-3 flex gap-2">
                      <Button asChild size="sm" className="flex-1 bg-antique-gold text-white hover:bg-hover-gold">
                        <Link href={`/hearings/${h.id}?tab=preparation`}>Prepare</Link>
                      </Button>
                      <Button asChild size="sm" variant="outline" className="flex-1">
                        <Link href={`/hearings/${h.id}?tab=outcome`}>Outcome</Link>
                      </Button>
                    </div>
                  </div>
                ))}
              </div>
              <div className="hidden overflow-x-auto md:block">
                <table className="w-full text-left text-sm">
                  <thead className="text-muted">
                    <tr>
                      <th className="py-2 pr-3">Time</th>
                      <th className="py-2 pr-3">Court</th>
                      <th className="py-2 pr-3">Case</th>
                      <th className="py-2 pr-3">Item</th>
                      <th className="py-2 pr-3">Advocate</th>
                      <th className="py-2 pr-3">Prep</th>
                      <th className="py-2">Action</th>
                    </tr>
                  </thead>
                  <tbody>
                    {(data?.todays_schedule ?? []).map((h) => (
                      <tr key={h.id} className="border-t border-border">
                        <td className="py-2 pr-3">
                          {h.hearing_time || h.approximate_time || "—"}
                        </td>
                        <td className="py-2 pr-3">
                          {h.court?.name ?? "—"}
                          {h.courtroom ? ` · CR ${h.courtroom}` : ""}
                        </td>
                        <td className="py-2 pr-3">
                          <div className="font-medium text-heading">
                            {h.court_case?.case_number ?? h.matter?.matter_number ?? "—"}
                          </div>
                          <div className="text-xs text-muted">{h.court_case?.title ?? h.title}</div>
                        </td>
                        <td className="py-2 pr-3">{h.item_number ?? "—"}</td>
                        <td className="py-2 pr-3">{h.assigned_advocate?.name ?? "—"}</td>
                        <td className="py-2 pr-3">
                          <StatusBadge status={h.preparation_status ?? "not_started"} />
                        </td>
                        <td className="py-2">
                          <Button asChild size="sm" className="bg-antique-gold text-white hover:bg-hover-gold">
                            <Link href={`/hearings/${h.id}?tab=preparation`}>Prepare</Link>
                          </Button>
                        </td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            </>
          ) : (
            <EmptyState title="No hearings in this range" description="Adjust filters or check the calendar." />
          )}
        </CardContent>
      </Card>

      <div className="grid gap-4 lg:grid-cols-2">
        <Card>
          <CardHeader>
            <CardTitle className="text-base">Tomorrow — needs preparation</CardTitle>
          </CardHeader>
          <CardContent className="space-y-2 text-sm">
            {(data?.tomorrow_preparation ?? []).length ? (
              (data?.tomorrow_preparation ?? []).map((h) => (
                <div key={h.id} className="flex items-center justify-between gap-2 border-b border-border py-2">
                  <div>
                    <p className="font-medium">{h.court_case?.case_number ?? h.title}</p>
                    <p className="text-xs text-muted">{h.court?.name}</p>
                  </div>
                  <Button asChild size="sm" variant="outline">
                    <Link href={`/hearings/${h.id}?tab=preparation`}>Open</Link>
                  </Button>
                </div>
              ))
            ) : (
              <p className="text-muted">No tomorrow hearings awaiting preparation.</p>
            )}
          </CardContent>
        </Card>

        <Card>
          <CardHeader>
            <CardTitle className="text-base">Court updates requiring review</CardTitle>
          </CardHeader>
          <CardContent className="space-y-2 text-sm">
            <p className="text-xs text-muted">{data?.meta?.court_updates_note}</p>
            {(data?.court_updates ?? []).length ? (
              (data?.court_updates as Array<Record<string, unknown>>).map((u) => (
                <div key={String(u.id)} className="border-b border-border py-2">
                  <p className="font-medium">{String(u.field_key)}</p>
                  <p className="text-xs text-muted">
                    {(u.court_case as { case_number?: string } | undefined)?.case_number ?? "Case"} ·{" "}
                    {String(u.existing_value || "—")} → {String(u.proposed_value || "—")}
                  </p>
                </div>
              ))
            ) : (
              <p className="text-muted">No pending provider updates.</p>
            )}
          </CardContent>
        </Card>
      </div>
    </div>
  );
}

function StatCard({ label, value, href }: { label: string; value: number; href: string }) {
  return (
    <Link href={href} className="block">
      <Card className="border-border bg-warm-secondary/30 transition hover:border-antique-gold/40">
        <CardContent className="p-4">
          <p className="text-xs text-muted">{label}</p>
          <p className="mt-1 text-2xl font-semibold tabular-nums text-heading">{value}</p>
        </CardContent>
      </Card>
    </Link>
  );
}
