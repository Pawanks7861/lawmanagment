"use client";

import { useQuery } from "@tanstack/react-query";
import Link from "next/link";
import { useMemo, useState } from "react";
import { Download, LayoutGrid, List } from "lucide-react";
import { PageHeader } from "@/components/layout/PageHeader";
import { EmptyState } from "@/components/shared/EmptyState";
import { LoadingSkeleton } from "@/components/shared/LoadingSkeleton";
import { StatusBadge } from "@/components/shared/StatusBadge";
import { fetchCourtDiary } from "@/lib/api/court-diary";
import { pdfExports } from "@/lib/api/exports";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { toast } from "sonner";

export default function DailyCourtDiaryPage() {
  const today = useMemo(() => new Date().toISOString().slice(0, 10), []);
  const [date, setDate] = useState(today);
  const [view, setView] = useState<"list" | "cards">("list");

  const { data, isLoading } = useQuery({
    queryKey: ["court-diary", date],
    queryFn: () => fetchCourtDiary({ date, per_page: 100 }),
  });

  const rows = data?.data ?? [];

  return (
    <div className="space-y-6 print:space-y-3">
      <PageHeader
        title="Daily Court Diary"
        description="Court-wise hearing list for the selected day. Item numbers shown only when recorded."
        action={
          <div className="flex flex-wrap gap-2 print:hidden">
            <Button
              size="sm"
              variant={view === "list" ? "default" : "outline"}
              className={view === "list" ? "bg-antique-gold text-white hover:bg-hover-gold" : ""}
              onClick={() => setView("list")}
            >
              <List className="h-4 w-4" />
              List
            </Button>
            <Button
              size="sm"
              variant={view === "cards" ? "default" : "outline"}
              className={view === "cards" ? "bg-antique-gold text-white hover:bg-hover-gold" : ""}
              onClick={() => setView("cards")}
            >
              <LayoutGrid className="h-4 w-4" />
              Cards
            </Button>
            <Button
              size="sm"
              variant="outline"
              onClick={() =>
                pdfExports.courtDiary({ date }).catch((err: Error) => toast.error(err.message))
              }
            >
              <Download className="h-4 w-4" />
              PDF
            </Button>
            <Button size="sm" variant="outline" onClick={() => window.print()}>
              Print
            </Button>
          </div>
        }
      />

      <Card className="print:border-0 print:shadow-none">
        <CardHeader className="print:hidden">
          <CardTitle className="text-base">Filters</CardTitle>
        </CardHeader>
        <CardContent className="grid gap-4 sm:grid-cols-3 max-w-3xl print:hidden">
          <div className="space-y-2">
            <Label htmlFor="diary-date">Hearing date</Label>
            <Input
              id="diary-date"
              type="date"
              value={date}
              onChange={(e) => setDate(e.target.value)}
            />
          </div>
        </CardContent>
      </Card>

      {isLoading ? (
        <LoadingSkeleton rows={6} />
      ) : rows.length === 0 ? (
        <EmptyState
          title="No hearings on this date"
          description="Pick another date or schedule a hearing from the calendar."
        />
      ) : view === "list" ? (
        <Card>
          <CardContent className="p-0">
            <div className="overflow-x-auto">
              <table className="w-full min-w-[720px] text-left text-sm">
                <thead className="border-b border-border text-muted">
                  <tr>
                    <th className="px-4 py-3">Time</th>
                    <th className="px-4 py-3">Court</th>
                    <th className="px-4 py-3">Case</th>
                    <th className="px-4 py-3">Item</th>
                    <th className="px-4 py-3">Advocate</th>
                    <th className="px-4 py-3">Prep</th>
                    <th className="px-4 py-3">Next</th>
                    <th className="px-4 py-3 print:hidden">Actions</th>
                  </tr>
                </thead>
                <tbody>
                  {rows.map((row) => (
                    <tr key={row.id} className="border-b border-border/70">
                      <td className="px-4 py-3 whitespace-nowrap">{row.hearing_time || "—"}</td>
                      <td className="px-4 py-3">
                        <div>{row.court || "—"}</div>
                        {row.courtroom ? (
                          <div className="text-xs text-muted">CR {row.courtroom}</div>
                        ) : null}
                      </td>
                      <td className="px-4 py-3">
                        <div className="font-medium text-heading">{row.case_number || "—"}</div>
                        <div className="text-xs text-muted line-clamp-2">{row.case_title}</div>
                      </td>
                      <td className="px-4 py-3">{row.item_number || "—"}</td>
                      <td className="px-4 py-3">{row.assigned_advocate || "—"}</td>
                      <td className="px-4 py-3">
                        <StatusBadge status={row.preparation_status ?? "not_started"} />
                      </td>
                      <td className="px-4 py-3 text-xs text-muted">{row.next_action || row.outcome || "—"}</td>
                      <td className="px-4 py-3 print:hidden">
                        <div className="flex flex-wrap gap-1">
                          <Button asChild size="sm" variant="outline">
                            <Link href={row.links.prepare}>Prepare</Link>
                          </Button>
                          <Button asChild size="sm" className="bg-antique-gold text-white hover:bg-hover-gold">
                            <Link href={row.links.outcome}>Outcome</Link>
                          </Button>
                        </div>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          </CardContent>
        </Card>
      ) : (
        <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
          {rows.map((row) => (
            <Card key={row.id} className="border-border">
              <CardContent className="space-y-3 p-4">
                <div className="flex items-start justify-between gap-2">
                  <div>
                    <p className="font-medium text-heading">{row.case_number || "Hearing"}</p>
                    <p className="text-xs text-muted line-clamp-2">{row.case_title}</p>
                  </div>
                  <StatusBadge status={row.preparation_status ?? "not_started"} />
                </div>
                <dl className="grid grid-cols-2 gap-2 text-xs">
                  <div>
                    <dt className="text-muted">Court</dt>
                    <dd>{row.court || "—"}{row.courtroom ? ` · CR ${row.courtroom}` : ""}</dd>
                  </div>
                  <div>
                    <dt className="text-muted">Time / item</dt>
                    <dd>
                      {row.hearing_time || "—"} · Item {row.item_number || "—"}
                    </dd>
                  </div>
                  <div>
                    <dt className="text-muted">Advocate</dt>
                    <dd>{row.assigned_advocate || "—"}</dd>
                  </div>
                  <div>
                    <dt className="text-muted">Next action</dt>
                    <dd>{row.next_action || row.outcome || "—"}</dd>
                  </div>
                </dl>
                <div className="flex gap-2 print:hidden">
                  <Button asChild size="sm" variant="outline" className="flex-1">
                    <Link href={row.links.prepare}>Prepare</Link>
                  </Button>
                  <Button asChild size="sm" className="flex-1 bg-antique-gold text-white hover:bg-hover-gold">
                    <Link href={row.links.outcome}>Outcome</Link>
                  </Button>
                </div>
              </CardContent>
            </Card>
          ))}
        </div>
      )}
    </div>
  );
}
