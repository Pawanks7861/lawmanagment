"use client";

import { useQuery } from "@tanstack/react-query";
import Link from "next/link";
import { useCallback, useState } from "react";
import { PageHeader } from "@/components/layout/PageHeader";
import { DataTable, type DataTableColumn } from "@/components/shared/DataTable";
import { SearchToolbar } from "@/components/shared/SearchToolbar";
import { StatusBadge } from "@/components/shared/StatusBadge";
import { fetchCourts } from "@/lib/api/courts";
import { DEFAULT_PAGE_SIZE, pageFromMeta } from "@/lib/api/query";
import { Button } from "@/components/ui/button";
import type { Court } from "@/types/api";

const columns: DataTableColumn<Court>[] = [
  { accessorKey: "name", header: "Court" },
  {
    accessorKey: "court_type",
    header: "Type",
    cell: ({ row }) => row.original.court_type ?? "—",
  },
  {
    id: "location",
    header: "Location",
    cell: ({ row }) =>
      [row.original.city, row.original.state].filter(Boolean).join(", ") || "—",
  },
  {
    accessorKey: "is_active",
    header: "Status",
    cell: ({ row }) => (
      <StatusBadge status={row.original.is_active ? "active" : "inactive"} />
    ),
  },
];

export default function CourtsSettingsPage() {
  const [pageIndex, setPageIndex] = useState(0);
  const [search, setSearch] = useState("");

  const onDebouncedSearch = useCallback((value: string) => {
    setSearch(value);
    setPageIndex(0);
  }, []);

  const { data, isLoading } = useQuery({
    queryKey: ["courts", pageIndex, search],
    queryFn: () =>
      fetchCourts({
        page: pageIndex + 1,
        per_page: DEFAULT_PAGE_SIZE,
        search: search || undefined,
      }),
  });

  const meta = data ? pageFromMeta(data.meta) : { pageCount: 1, total: 0 };

  return (
    <div className="space-y-6">
      <PageHeader
        title="Court directory"
        description="Courts referenced across matters and hearings."
        action={
          <Button asChild variant="outline" size="sm">
            <Link href="/settings">Back to settings</Link>
          </Button>
        }
      />
      <SearchToolbar
        onDebouncedSearch={onDebouncedSearch}
        placeholder="Search courts…"
      />
      <DataTable
        columns={columns}
        data={data?.data ?? []}
        pageIndex={pageIndex}
        pageCount={meta.pageCount}
        total={meta.total}
        onPageChange={setPageIndex}
        isLoading={isLoading}
        emptyTitle="No courts"
        emptyDescription="Add courts used by this chamber (no demo courts are required)."
      />
    </div>
  );
}