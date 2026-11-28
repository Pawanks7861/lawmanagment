"use client";

import { useQuery } from "@tanstack/react-query";
import Link from "next/link";
import { useState } from "react";
import { Plus } from "lucide-react";
import { format, parseISO, isValid } from "date-fns";
import { PageHeader } from "@/components/layout/PageHeader";
import { DataTable, type DataTableColumn } from "@/components/shared/DataTable";
import { CauseListSourceBadge } from "@/components/cause-lists/CauseListSourceBadge";
import { fetchCauseLists, isCauseListsNotFound } from "@/lib/api/cause-lists";
import { pdfExports } from "@/lib/api/exports";
import { toast } from "sonner";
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
import type { CauseListEntry } from "@/types/api";

function fmtDate(value: string) {
  try {
    const d = parseISO(value);
    return isValid(d) ? format(d, "dd MMM yyyy") : value;
  } catch {
    return value;
  }
}

const columns: DataTableColumn<CauseListEntry>[] = [
  {
    accessorKey: "list_date",
    header: "Date",
    cell: ({ row }) => fmtDate(row.original.list_date),
  },
  {
    id: "court",
    header: "Court",
    cell: ({ row }) => row.original.court?.name ?? "—",
  },
  {
    accessorKey: "item_number",
    header: "Item",
    cell: ({ row }) => row.original.item_number ?? "—",
  },
  {
    accessorKey: "case_number",
    header: "Case",
    cell: ({ row }) => row.original.case_number ?? "—",
  },
  {
    accessorKey: "party_names",
    header: "Parties",
    cell: ({ row }) => (
      <span className="line-clamp-1 max-w-[200px]">
        {row.original.party_names ?? "—"}
      </span>
    ),
  },
  {
    accessorKey: "source",
    header: "Source",
    cell: ({ row }) => <CauseListSourceBadge source={row.original.source} />,
  },
];

export default function CauseListsPage() {
  const [pageIndex, setPageIndex] = useState(0);
  const [listDate, setListDate] = useState("");
  const [courtId, setCourtId] = useState("all");

  const { data: courtsData } = useQuery({
    queryKey: ["courts", "cause-lists"],
    queryFn: () => fetchCourts({ per_page: 100 }),
  });

  const { data, isLoading, error, isError } = useQuery({
    queryKey: ["cause-lists", pageIndex, listDate, courtId],
    queryFn: () =>
      fetchCauseLists({
        page: pageIndex + 1,
        per_page: DEFAULT_PAGE_SIZE,
        list_date: listDate || undefined,
        date: listDate || undefined,
        court_id: courtId !== "all" ? courtId : undefined,
      }),
    retry: (count, err) => !(err instanceof ApiError && err.status === 401) && count < 1,
  });

  const meta = data ? pageFromMeta(data.meta) : { pageCount: 1, total: 0 };
  const courts = courtsData?.data ?? [];

  return (
    <div className="space-y-6">
      <PageHeader
        title="Cause lists"
        description="Daily cause lists by date and court — manual, imported, or unverified."
        action={
          <div className="flex gap-2">
            {listDate ? (
              <Button
                size="sm"
                className="bg-accent-gold text-white hover:bg-accent-gold/90"
                onClick={() =>
                  pdfExports
                    .dailyCauseList({
                      date: listDate,
                      court_id: courtId !== "all" ? courtId : undefined,
                    })
                    .catch((err: Error) => toast.error(err.message))
                }
              >
                Download PDF
              </Button>
            ) : null}
            <Button asChild>
              <Link href="/cause-lists/new">
                <Plus className="h-4 w-4" />
                Add entry
              </Link>
            </Button>
          </div>
        }
      />

      {isError && !isCauseListsNotFound(error) ? (
        <Badge variant="warning">Could not reach cause lists API.</Badge>
      ) : null}

      <div className="flex flex-wrap gap-3 rounded-lg border border-border bg-card p-4">
        <Input
          type="date"
          value={listDate}
          onChange={(e) => {
            setListDate(e.target.value);
            setPageIndex(0);
          }}
          className="w-[160px] bg-warm-secondary/30"
        />
        <Select
          value={courtId}
          onValueChange={(v) => {
            setCourtId(v);
            setPageIndex(0);
          }}
        >
          <SelectTrigger className="w-[200px] bg-card">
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

      <DataTable
        columns={columns}
        data={data?.data ?? []}
        pageIndex={pageIndex}
        pageCount={meta.pageCount}
        total={meta.total}
        onPageChange={setPageIndex}
        isLoading={isLoading}
        emptyTitle="No cause list entries"
        emptyDescription="Add a manual row or import from court file."
      />
    </div>
  );
}