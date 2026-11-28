"use client";

import { useQuery } from "@tanstack/react-query";
import Link from "next/link";
import { useCallback, useState } from "react";
import { CalendarDays, Plus } from "lucide-react";
import { format, parseISO, isValid } from "date-fns";
import { PageHeader } from "@/components/layout/PageHeader";
import { DataTable, type DataTableColumn } from "@/components/shared/DataTable";
import { StatusBadge } from "@/components/shared/StatusBadge";
import { fetchHearings, isHearingsNotFound } from "@/lib/api/hearings";
import { fetchCourts } from "@/lib/api/courts";
import { DEFAULT_PAGE_SIZE, pageFromMeta } from "@/lib/api/query";
import { ApiError } from "@/lib/api/client";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Badge } from "@/components/ui/badge";
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from "@/components/ui/select";
import type { Hearing } from "@/types/api";

function formatHearingDate(value: string) {
  try {
    const d = parseISO(value);
    return isValid(d) ? format(d, "dd MMM yyyy") : value;
  } catch {
    return value;
  }
}

const columns: DataTableColumn<Hearing>[] = [
  {
    accessorKey: "title",
    header: "Hearing",
    cell: ({ row }) => (
      <Link
        href={`/hearings/${row.original.id}`}
        className="font-medium text-heading hover:text-antique-gold"
      >
        {row.original.title}
      </Link>
    ),
  },
  {
    accessorKey: "scheduled_at",
    header: "Date",
    cell: ({ row }) => formatHearingDate(row.original.scheduled_at),
  },
  {
    id: "court",
    header: "Court",
    cell: ({ row }) =>
      row.original.court?.name ??
      row.original.court_name ??
      "—",
  },
  {
    id: "advocate",
    header: "Advocate",
    cell: ({ row }) => row.original.assigned_advocate?.name ?? "—",
  },
  {
    accessorKey: "status",
    header: "Status",
    cell: ({ row }) => <StatusBadge status={row.original.status} />,
  },
];

export default function HearingsPage() {
  const [pageIndex, setPageIndex] = useState(0);
  const [dateFrom, setDateFrom] = useState("");
  const [courtId, setCourtId] = useState("all");
  const [advocateId, setAdvocateId] = useState("all");
  const [status, setStatus] = useState("all");

  const { data: courtsData } = useQuery({
    queryKey: ["courts", "hearings-filter"],
    queryFn: () => fetchCourts({ per_page: 100 }),
  });

  const { data, isLoading, error, isError } = useQuery({
    queryKey: ["hearings", pageIndex, dateFrom, courtId, advocateId, status],
    queryFn: () =>
      fetchHearings({
        page: pageIndex + 1,
        per_page: DEFAULT_PAGE_SIZE,
        date: dateFrom || undefined,
        from: dateFrom || undefined,
        court_id: courtId !== "all" ? courtId : undefined,
        advocate_id: advocateId !== "all" ? advocateId : undefined,
        status: status !== "all" ? status : undefined,
      }),
    retry: (count, err) => !(err instanceof ApiError && err.status === 401) && count < 1,
  });

  const meta = data ? pageFromMeta(data.meta) : { pageCount: 1, total: 0 };
  const courts = courtsData?.data ?? [];

  const onFilterChange = useCallback(() => setPageIndex(0), []);

  return (
    <div className="space-y-6">
      <PageHeader
        title="Hearings"
        description="Court dates with filters by bench, advocate, and status."
        action={
          <div className="flex flex-wrap gap-2">
            <Button variant="outline" asChild>
              <Link href="/hearings/calendar">
                <CalendarDays className="h-4 w-4" />
                Calendar
              </Link>
            </Button>
            <Button asChild>
              <Link href="/hearings/new">
                <Plus className="h-4 w-4" />
                Schedule hearing
              </Link>
            </Button>
          </div>
        }
      />

      {isError && !isHearingsNotFound(error) ? (
        <Badge variant="warning">Could not reach hearings API — showing empty list.</Badge>
      ) : null}

      <div className="flex flex-wrap gap-3 rounded-lg border border-border bg-card p-4">
        <div className="space-y-1">
          <span className="text-xs text-muted">Date</span>
          <Input
            type="date"
            value={dateFrom}
            onChange={(e) => {
              setDateFrom(e.target.value);
              onFilterChange();
            }}
            className="w-[160px] bg-warm-secondary/30"
          />
        </div>
        <div className="space-y-1">
          <span className="text-xs text-muted">Court</span>
          <Select
            value={courtId}
            onValueChange={(v) => {
              setCourtId(v);
              onFilterChange();
            }}
          >
            <SelectTrigger className="w-[180px] bg-card">
              <SelectValue placeholder="Court" />
            </SelectTrigger>
            <SelectContent>
              <SelectItem value="all">All courts</SelectItem>
              {courts.map((c) => (
                <SelectItem key={c.id} value={String(c.id)}>
                  {c.name}
                </SelectItem>
              ))}
            </SelectContent>
          </Select>
        </div>
        <div className="space-y-1">
          <span className="text-xs text-muted">Advocate ID</span>
          <Input
            placeholder="Advocate id"
            value={advocateId === "all" ? "" : advocateId}
            onChange={(e) => {
              setAdvocateId(e.target.value || "all");
              onFilterChange();
            }}
            className="w-[120px] bg-warm-secondary/30"
          />
        </div>
        <div className="space-y-1">
          <span className="text-xs text-muted">Status</span>
          <Select
            value={status}
            onValueChange={(v) => {
              setStatus(v);
              onFilterChange();
            }}
          >
            <SelectTrigger className="w-[140px] bg-card">
              <SelectValue placeholder="Status" />
            </SelectTrigger>
            <SelectContent>
              <SelectItem value="all">All</SelectItem>
              <SelectItem value="scheduled">Scheduled</SelectItem>
              <SelectItem value="completed">Completed</SelectItem>
              <SelectItem value="adjourned">Adjourned</SelectItem>
              <SelectItem value="cancelled">Cancelled</SelectItem>
            </SelectContent>
          </Select>
        </div>
      </div>

      <DataTable
        columns={columns}
        data={data?.data ?? []}
        pageIndex={pageIndex}
        pageCount={meta.pageCount}
        total={meta.total}
        onPageChange={setPageIndex}
        isLoading={isLoading}
        emptyTitle="No upcoming hearings."
        emptyDescription="Schedule a hearing or open the calendar view."
      />
    </div>
  );
}