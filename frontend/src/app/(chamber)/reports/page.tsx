"use client";

import { useQuery } from "@tanstack/react-query";
import Link from "next/link";
import { useState } from "react";
import { Download } from "lucide-react";
import {
  Bar,
  BarChart,
  CartesianGrid,
  Cell,
  Pie,
  PieChart,
  ResponsiveContainer,
  Tooltip,
  XAxis,
  YAxis,
} from "recharts";
import { PageHeader } from "@/components/layout/PageHeader";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { downloadReportCsv, fetchReport } from "@/lib/api/reports";
import { apiClient } from "@/lib/api/client";
import { pdfExports } from "@/lib/api/exports";
import { toast } from "sonner";
import { LoadingSkeleton } from "@/components/shared/LoadingSkeleton";

type PrepDailyRow = {
  hearing_id: number;
  hearing_date?: string;
  court?: string | null;
  case_number?: string | null;
  advocate?: string | null;
  preparation_status?: string | null;
  pending_items?: number;
  overdue_tasks?: number;
};

type PrepWorkload = {
  upcoming_hearings: number;
  hearings_awaiting_preparation: number;
  pending_review_tasks: number;
  overdue_tasks: number;
};

const CHART_COLORS = ["#D7AE6A", "#B58A49", "#8B7355", "#5C534A"];

const REPORT_LINKS = [
  { group: "Cases", items: [
    { key: "cases-by-category", label: "Case category" },
    { key: "cases-by-advocate", label: "Advocate-wise cases" },
    { key: "inactive-matters", label: "Cases without recent activity" },
  ]},
  { group: "Hearings", items: [
    { key: "upcoming-hearings", label: "Upcoming hearings" },
    { key: "overdue-preparations", label: "Hearing preparation" },
    { key: "adjournment-history", label: "Adjournment history" },
    { href: "/hearings/diary", label: "Daily court diary" },
  ]},
  { group: "Tasks", items: [
    { key: "pending-tasks", label: "Pending tasks" },
    { key: "overdue-tasks", label: "Overdue tasks" },
    { href: "/team/workload", label: "Advocate workload" },
  ]},
  { group: "Finance", items: [
    { key: "outstanding-payments", label: "Client outstanding" },
    { key: "invoice-register", label: "Invoice register" },
    { key: "fee-collections", label: "Payment collection" },
    { key: "monthly-income-summary", label: "Monthly income summary" },
    { key: "matter-expenses", label: "Matter-wise expenses" },
  ]},
];

export default function ReportsPage() {
  const [from, setFrom] = useState("");
  const [to, setTo] = useState("");
  const [activeKey, setActiveKey] = useState("inactive-matters");
  const filters = { from: from || undefined, to: to || undefined };

  const { data: byCategory, isLoading: loadingCategory } = useQuery({
    queryKey: ["report", "cases-by-category", filters],
    queryFn: () => fetchReport<{ category: string; count: number }[]>("cases-by-category", filters),
  });

  const { data: feeCollections, isLoading: loadingFees } = useQuery({
    queryKey: ["report", "fee-collections", filters],
    queryFn: () =>
      fetchReport<{
        fees_recorded: string;
        payments_received: string;
      }>("fee-collections", filters),
  });

  const { data: activeReport, isLoading: loadingActive } = useQuery({
    queryKey: ["report", activeKey, filters],
    queryFn: () => fetchReport<unknown>(activeKey, filters),
  });

  const categoryData = byCategory?.result ?? [];
  const feeBar = feeCollections
    ? [
        { name: "Fees recorded", value: parseFloat(feeCollections.result.fees_recorded) || 0 },
        { name: "Collected", value: parseFloat(feeCollections.result.payments_received) || 0 },
      ]
    : [];

  const { data: prepDaily, isLoading: loadingPrepDaily } = useQuery({
    queryKey: ["report", "hearing-preparation-daily"],
    queryFn: async () => {
      const res = await apiClient<{ data: PrepDailyRow[] }>("/api/v1/reports/hearing-preparation-daily");
      return res.data;
    },
  });

  const { data: prepWorkload, isLoading: loadingPrepWorkload } = useQuery({
    queryKey: ["report", "hearing-preparation-workload"],
    queryFn: async () => {
      const res = await apiClient<{ data: PrepWorkload }>("/api/v1/reports/hearing-preparation-workload");
      return res.data;
    },
  });

  const resultRows = Array.isArray(activeReport?.result)
    ? (activeReport?.result as Array<Record<string, unknown>>)
    : Array.isArray((activeReport?.result as { months?: unknown[] } | undefined)?.months)
      ? ((activeReport?.result as { months: Array<Record<string, unknown>> }).months)
      : Array.isArray((activeReport?.result as { invoices?: unknown[] } | undefined)?.invoices)
        ? ((activeReport?.result as { invoices: Array<Record<string, unknown>> }).invoices)
        : [];

  return (
    <div className="space-y-6">
      <PageHeader
        title="Reports & analytics"
        description="Operational chamber reports. Figures are practice ledgers — not statutory accounting certification."
      />

      <Card>
        <CardHeader>
          <CardTitle className="text-base">Filters</CardTitle>
        </CardHeader>
        <CardContent className="grid gap-4 sm:grid-cols-2 max-w-xl">
          <div className="space-y-2">
            <Label htmlFor="from">From</Label>
            <Input id="from" type="date" value={from} onChange={(e) => setFrom(e.target.value)} />
          </div>
          <div className="space-y-2">
            <Label htmlFor="to">To</Label>
            <Input id="to" type="date" value={to} onChange={(e) => setTo(e.target.value)} />
          </div>
        </CardContent>
      </Card>

      <div className="grid gap-4 lg:grid-cols-4">
        {REPORT_LINKS.map((group) => (
          <Card key={group.group}>
            <CardHeader>
              <CardTitle className="text-base">{group.group}</CardTitle>
            </CardHeader>
            <CardContent className="space-y-1">
              {group.items.map((item) =>
                "href" in item && item.href ? (
                  <Link
                    key={item.label}
                    href={item.href}
                    className="block rounded-md px-2 py-1.5 text-sm hover:bg-warm-secondary"
                  >
                    {item.label}
                  </Link>
                ) : (
                  <button
                    key={item.label}
                    type="button"
                    className={`block w-full rounded-md px-2 py-1.5 text-left text-sm hover:bg-warm-secondary ${
                      activeKey === item.key ? "bg-warm-secondary text-antique-gold" : ""
                    }`}
                    onClick={() => item.key && setActiveKey(item.key)}
                  >
                    {item.label}
                  </button>
                )
              )}
            </CardContent>
          </Card>
        ))}
      </div>

      <Card>
        <CardHeader className="flex flex-row flex-wrap items-center justify-between gap-2">
          <CardTitle className="text-base capitalize">{activeKey.replace(/-/g, " ")}</CardTitle>
          <div className="flex flex-wrap gap-2">
            {activeKey === "invoice-register" ? (
              <Button
                variant="outline"
                size="sm"
                onClick={() =>
                  downloadReportCsv("/api/v1/reports/invoice-register/export", "invoice-register.csv", filters)
                }
              >
                <Download className="h-4 w-4" />
                CSV
              </Button>
            ) : null}
            {activeKey === "fee-collections" ? (
              <Button
                variant="outline"
                size="sm"
                onClick={() =>
                  downloadReportCsv("/api/v1/reports/fee-collections/export", "fee-collections.csv", filters)
                }
              >
                <Download className="h-4 w-4" />
                CSV
              </Button>
            ) : null}
          </div>
        </CardHeader>
        <CardContent>
          {loadingActive ? (
            <LoadingSkeleton rows={5} />
          ) : resultRows.length === 0 ? (
            <p className="text-sm text-muted">No rows for the selected filters.</p>
          ) : (
            <div className="overflow-x-auto">
              <table className="w-full min-w-[640px] text-left text-sm">
                <thead>
                  <tr className="border-b text-muted">
                    {Object.keys(resultRows[0])
                      .filter((k) => typeof resultRows[0][k] !== "object" || resultRows[0][k] === null)
                      .slice(0, 6)
                      .map((key) => (
                        <th key={key} className="py-2 pr-3 capitalize">
                          {key.replace(/_/g, " ")}
                        </th>
                      ))}
                  </tr>
                </thead>
                <tbody>
                  {resultRows.slice(0, 50).map((row, idx) => (
                    <tr key={idx} className="border-b border-border/60">
                      {Object.entries(row)
                        .filter(([, v]) => typeof v !== "object" || v === null)
                        .slice(0, 6)
                        .map(([key, value]) => (
                          <td key={key} className="py-2 pr-3">
                            {value == null ? "—" : String(value)}
                          </td>
                        ))}
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
        </CardContent>
      </Card>

      <div className="grid gap-4 lg:grid-cols-2">
        <Card>
          <CardHeader>
            <CardTitle className="text-base">Matters by category</CardTitle>
          </CardHeader>
          <CardContent className="h-[280px]">
            {loadingCategory ? (
              <LoadingSkeleton rows={4} />
            ) : (
              <ResponsiveContainer width="100%" height="100%">
                <PieChart>
                  <Pie data={categoryData} dataKey="count" nameKey="category" cx="50%" cy="50%" outerRadius={90} label>
                    {categoryData.map((_, index) => (
                      <Cell key={index} fill={CHART_COLORS[index % CHART_COLORS.length]} />
                    ))}
                  </Pie>
                  <Tooltip />
                </PieChart>
              </ResponsiveContainer>
            )}
          </CardContent>
        </Card>

        <Card>
          <CardHeader className="flex flex-row items-center justify-between gap-2">
            <CardTitle className="text-base">Fee collections</CardTitle>
            <Button
              variant="outline"
              size="sm"
              onClick={() =>
                downloadReportCsv("/api/v1/reports/fee-collections/export", "fee-collections.csv", filters)
              }
            >
              <Download className="h-4 w-4" />
              CSV
            </Button>
          </CardHeader>
          <CardContent className="h-[280px]">
            {loadingFees ? (
              <LoadingSkeleton rows={4} />
            ) : (
              <ResponsiveContainer width="100%" height="100%">
                <BarChart data={feeBar}>
                  <CartesianGrid strokeDasharray="3 3" vertical={false} stroke="#E8E0D5" />
                  <XAxis dataKey="name" tick={{ fontSize: 12, fill: "#80796F" }} />
                  <YAxis tick={{ fontSize: 11, fill: "#80796F" }} />
                  <Tooltip />
                  <Bar dataKey="value" fill="#D7AE6A" radius={[4, 4, 0, 0]} />
                </BarChart>
              </ResponsiveContainer>
            )}
          </CardContent>
        </Card>
      </div>

      <div className="grid gap-4 lg:grid-cols-2">
        <Card>
          <CardHeader>
            <CardTitle className="text-base">Daily hearing preparation</CardTitle>
          </CardHeader>
          <CardContent>
            {loadingPrepDaily ? (
              <LoadingSkeleton rows={4} />
            ) : (prepDaily ?? []).length === 0 ? (
              <p className="text-sm text-muted">No scheduled hearings for today.</p>
            ) : (
              <div className="overflow-x-auto">
                <table className="w-full text-sm">
                  <thead>
                    <tr className="border-b text-left text-muted">
                      <th className="py-2 pr-2">Case</th>
                      <th className="py-2 pr-2">Advocate</th>
                      <th className="py-2 pr-2">Status</th>
                      <th className="py-2">Pending</th>
                    </tr>
                  </thead>
                  <tbody>
                    {(prepDaily ?? []).slice(0, 8).map((row) => (
                      <tr key={row.hearing_id} className="border-b border-border/60">
                        <td className="py-2 pr-2">
                          <Link href={`/hearings/${row.hearing_id}?tab=preparation`} className="hover:text-antique-gold">
                            {row.case_number ?? `#${row.hearing_id}`}
                          </Link>
                        </td>
                        <td className="py-2 pr-2">{row.advocate ?? "—"}</td>
                        <td className="py-2 pr-2">{row.preparation_status ?? "—"}</td>
                        <td className="py-2">{row.pending_items ?? 0}</td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            )}
          </CardContent>
        </Card>
        <Card>
          <CardHeader>
            <CardTitle className="text-base">Advocate workload</CardTitle>
          </CardHeader>
          <CardContent>
            {loadingPrepWorkload ? (
              <LoadingSkeleton rows={4} />
            ) : (
              <dl className="grid grid-cols-2 gap-3 text-sm">
                <div>
                  <dt className="text-muted">Upcoming hearings</dt>
                  <dd className="text-lg font-medium text-heading">{prepWorkload?.upcoming_hearings ?? 0}</dd>
                </div>
                <div>
                  <dt className="text-muted">Awaiting preparation</dt>
                  <dd className="text-lg font-medium text-heading">
                    {prepWorkload?.hearings_awaiting_preparation ?? 0}
                  </dd>
                </div>
                <div>
                  <dt className="text-muted">Pending tasks</dt>
                  <dd className="text-lg font-medium text-heading">{prepWorkload?.pending_review_tasks ?? 0}</dd>
                </div>
                <div>
                  <dt className="text-muted">Overdue tasks</dt>
                  <dd className="text-lg font-medium text-heading">{prepWorkload?.overdue_tasks ?? 0}</dd>
                </div>
              </dl>
            )}
            <Button asChild variant="outline" size="sm" className="mt-4">
              <Link href="/team/workload">Open team workload</Link>
            </Button>
          </CardContent>
        </Card>
      </div>

      <Card>
        <CardHeader>
          <CardTitle className="text-base">Exports</CardTitle>
        </CardHeader>
        <CardContent className="flex flex-wrap gap-2">
          <Button
            variant="outline"
            size="sm"
            onClick={() =>
              downloadReportCsv("/api/v1/reports/outstanding-payments/export", "outstanding.csv", filters)
            }
          >
            Outstanding payments CSV
          </Button>
          <Button
            variant="outline"
            size="sm"
            onClick={() =>
              downloadReportCsv("/api/v1/reports/client-wise-billing/export", "client-billing.csv", filters)
            }
          >
            Client billing CSV
          </Button>
          <Button
            variant="outline"
            size="sm"
            onClick={() =>
              downloadReportCsv("/api/v1/reports/invoice-register/export", "invoice-register.csv", filters)
            }
          >
            Invoice register CSV
          </Button>
          <Button
            size="sm"
            className="bg-accent-gold text-white hover:bg-accent-gold/90"
            onClick={() =>
              pdfExports
                .hearingSchedule({ from: filters.from, to: filters.to })
                .catch((err: Error) => toast.error(err.message))
            }
          >
            Hearing schedule PDF
          </Button>
          <Button
            size="sm"
            className="bg-accent-gold text-white hover:bg-accent-gold/90"
            onClick={() =>
              pdfExports.courtDiary({ date: new Date().toISOString().slice(0, 10) }).catch((err: Error) =>
                toast.error(err.message)
              )
            }
          >
            Court diary PDF
          </Button>
          <Button
            variant="outline"
            size="sm"
            onClick={() =>
              pdfExports.taskReport({ from: filters.from, to: filters.to }).catch((err: Error) =>
                toast.error(err.message)
              )
            }
          >
            Task report PDF
          </Button>
        </CardContent>
      </Card>
    </div>
  );
}
