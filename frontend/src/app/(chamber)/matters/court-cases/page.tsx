"use client";

import { useQuery } from "@tanstack/react-query";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { Plus } from "lucide-react";
import { useMemo, useState } from "react";
import { PageHeader } from "@/components/layout/PageHeader";
import { ClientSelector } from "@/components/shared/ClientSelector";
import { DataTable, type DataTableColumn } from "@/components/shared/DataTable";
import { SearchToolbar } from "@/components/shared/SearchToolbar";
import { StatusBadge } from "@/components/shared/StatusBadge";
import { fetchCourts } from "@/lib/api/courts";
import { fetchCourtCases } from "@/lib/api/matters";
import { DEFAULT_PAGE_SIZE, pageFromMeta } from "@/lib/api/query";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from "@/components/ui/select";
import type { CourtCase } from "@/types/api";

const STATUS_OPTIONS = [
  { value: "all", label: "All statuses" },
  { value: "active", label: "Active" },
  { value: "pending", label: "Pending" },
  { value: "disposed", label: "Disposed" },
  { value: "stayed", label: "Stayed" },
  { value: "closed", label: "Closed" },
];

export default function CourtCasesPage() {
  const router = useRouter();
  const [pageIndex, setPageIndex] = useState(0);
  const [search, setSearch] = useState("");
  const [status, setStatus] = useState("all");
  const [courtId, setCourtId] = useState<string>("all");
  const [clientId, setClientId] = useState<number | null>(null);
  const [caseType, setCaseType] = useState("");
  const [hearingFrom, setHearingFrom] = useState("");
  const [hearingTo, setHearingTo] = useState("");

  const { data: courts } = useQuery({
    queryKey: ["courts", "filter"],
    queryFn: () => fetchCourts({ per_page: 100 }),
  });

  const queryParams = useMemo(
    () => ({
      page: pageIndex + 1,
      per_page: DEFAULT_PAGE_SIZE,
      ...(search ? { search } : {}),
      ...(status !== "all" ? { status } : {}),
      ...(courtId !== "all" ? { court_id: Number(courtId) } : {}),
      ...(clientId ? { client_id: clientId } : {}),
      ...(caseType.trim() ? { case_type: caseType.trim() } : {}),
      ...(hearingFrom ? { next_hearing_from: hearingFrom } : {}),
      ...(hearingTo ? { next_hearing_to: hearingTo } : {}),
    }),
    [pageIndex, search, status, courtId, clientId, caseType, hearingFrom, hearingTo]
  );

  const { data, isLoading } = useQuery({
    queryKey: ["court-cases", queryParams],
    queryFn: () => fetchCourtCases(queryParams),
  });
  const meta = data ? pageFromMeta(data.meta) : { pageCount: 1, total: 0 };

  const columns: DataTableColumn<CourtCase>[] = [
    {
      accessorKey: "case_number",
      header: "Case number",
      cell: ({ row }) => (
        <Link
          href={
            row.original.matter_id
              ? `/matters/${row.original.matter_id}/cases/${row.original.id}`
              : `/matters/court-cases`
          }
          className="font-medium text-heading hover:text-antique-gold"
          onClick={(e) => e.stopPropagation()}
        >
          {row.original.case_number}
        </Link>
      ),
    },
    {
      accessorKey: "title",
      header: "Case title",
      cell: ({ row }) => row.original.title ?? "—",
    },
    {
      id: "client",
      header: "Client",
      cell: ({ row }) => row.original.matter?.client?.name ?? "—",
    },
    {
      id: "matter",
      header: "Matter",
      cell: ({ row }) =>
        row.original.matter
          ? `${row.original.matter.matter_number}`
          : "—",
    },
    {
      id: "court",
      header: "Court",
      cell: ({ row }) => row.original.court?.name ?? "—",
    },
    {
      accessorKey: "case_type",
      header: "Case type",
      cell: ({ row }) => row.original.case_type ?? "—",
    },
    {
      id: "next_hearing",
      header: "Next hearing",
      cell: ({ row }) =>
        row.original.next_hearing?.scheduled_at
          ? new Date(row.original.next_hearing.scheduled_at).toLocaleString("en-IN")
          : "—",
    },
    {
      id: "advocate",
      header: "Advocate",
      cell: ({ row }) => row.original.matter?.assigned_advocate?.name ?? "—",
    },
    {
      accessorKey: "status",
      header: "Status",
      cell: ({ row }) => <StatusBadge status={row.original.status} />,
    },
  ];

  return (
    <div className="space-y-6">
      <PageHeader
        title="Court Cases"
        description="Manage litigation cases, court details, hearings, parties and legal proceedings."
        action={
          <div className="flex flex-wrap gap-2">
            <Button asChild variant="outline" size="sm">
              <Link href="/matters">All matters</Link>
            </Button>
            <Button asChild size="sm" className="bg-antique-gold text-white hover:bg-hover-gold">
              <Link href="/matters/court-cases/new">
                <Plus className="mr-1 h-4 w-4" />
                Add Court Case
              </Link>
            </Button>
          </div>
        }
      />

      <SearchToolbar
        onDebouncedSearch={(value) => {
          setSearch(value);
          setPageIndex(0);
        }}
        placeholder="Search case no., CNR, title, client, court…"
      >
        <Select
          value={status}
          onValueChange={(value) => {
            setStatus(value);
            setPageIndex(0);
          }}
        >
          <SelectTrigger className="w-[150px]">
            <SelectValue placeholder="Status" />
          </SelectTrigger>
          <SelectContent>
            {STATUS_OPTIONS.map((option) => (
              <SelectItem key={option.value} value={option.value}>
                {option.label}
              </SelectItem>
            ))}
          </SelectContent>
        </Select>
        <Select
          value={courtId}
          onValueChange={(value) => {
            setCourtId(value);
            setPageIndex(0);
          }}
        >
          <SelectTrigger className="w-[180px]">
            <SelectValue placeholder="Court" />
          </SelectTrigger>
          <SelectContent>
            <SelectItem value="all">All courts</SelectItem>
            {(courts?.data ?? []).map((court) => (
              <SelectItem key={court.id} value={String(court.id)}>
                {court.name}
              </SelectItem>
            ))}
          </SelectContent>
        </Select>
        <div className="w-[200px]">
          <ClientSelector
            value={clientId}
            onChange={(id) => {
              setClientId(id);
              setPageIndex(0);
            }}
            placeholder="Filter by client"
          />
        </div>
        <Input
          className="w-[140px]"
          placeholder="Case type"
          value={caseType}
          onChange={(e) => {
            setCaseType(e.target.value);
            setPageIndex(0);
          }}
        />
        <Input
          type="date"
          className="w-[150px]"
          value={hearingFrom}
          onChange={(e) => {
            setHearingFrom(e.target.value);
            setPageIndex(0);
          }}
          aria-label="Next hearing from"
        />
        <Input
          type="date"
          className="w-[150px]"
          value={hearingTo}
          onChange={(e) => {
            setHearingTo(e.target.value);
            setPageIndex(0);
          }}
          aria-label="Next hearing to"
        />
      </SearchToolbar>

      <DataTable
        columns={columns}
        data={data?.data ?? []}
        isLoading={isLoading}
        pageIndex={pageIndex}
        pageCount={meta.pageCount}
        total={meta.total}
        onPageChange={setPageIndex}
        onRowClick={(row) => {
          if (row.matter_id) {
            router.push(`/matters/${row.matter_id}/cases/${row.id}`);
          }
        }}
        emptyTitle="No court cases registered yet."
        emptyDescription="Register a court proceeding against an existing matter. A matter can hold multiple cases."
      />
    </div>
  );
}
