"use client";

import { useQuery } from "@tanstack/react-query";
import Link from "next/link";
import { useCallback, useState } from "react";
import { Plus } from "lucide-react";
import { PageHeader } from "@/components/layout/PageHeader";
import { DataTable, type DataTableColumn } from "@/components/shared/DataTable";
import { SearchToolbar } from "@/components/shared/SearchToolbar";
import { StatusBadge } from "@/components/shared/StatusBadge";
import { PermissionGuard } from "@/components/shared/PermissionGuard";
import { fetchMatters } from "@/lib/api/matters";
import { fetchMatterCategories } from "@/lib/api/categories";
import { DEFAULT_PAGE_SIZE, pageFromMeta } from "@/lib/api/query";
import { Button } from "@/components/ui/button";
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from "@/components/ui/select";
import type { Matter } from "@/types/api";

const columns: DataTableColumn<Matter>[] = [
  {
    accessorKey: "title",
    header: "Matter",
    cell: ({ row }) => (
      <Link
        href={`/matters/${row.original.id}`}
        className="font-medium text-heading hover:text-antique-gold"
      >
        {row.original.title}
      </Link>
    ),
  },
  {
    accessorKey: "matter_number",
    header: "Number",
  },
  {
    id: "client",
    header: "Client",
    cell: ({ row }) => row.original.client?.name ?? "—",
  },
  {
    id: "category",
    header: "Category",
    cell: ({ row }) => row.original.category?.name ?? "—",
  },
  {
    accessorKey: "priority",
    header: "Priority",
    cell: ({ row }) => <StatusBadge status={row.original.priority} />,
  },
  {
    accessorKey: "status",
    header: "Status",
    cell: ({ row }) => <StatusBadge status={row.original.status} />,
  },
];

export default function MattersPage() {
  const [pageIndex, setPageIndex] = useState(0);
  const [search, setSearch] = useState("");
  const [status, setStatus] = useState("all");
  const [categoryId, setCategoryId] = useState("all");
  const [advocateId, setAdvocateId] = useState("");

  const onDebouncedSearch = useCallback((value: string) => {
    setSearch(value);
    setPageIndex(0);
  }, []);

  const { data: categories = [] } = useQuery({
    queryKey: ["matter-categories"],
    queryFn: fetchMatterCategories,
  });

  const { data, isLoading } = useQuery({
    queryKey: ["matters", pageIndex, search, status, categoryId, advocateId],
    queryFn: () =>
      fetchMatters({
        page: pageIndex + 1,
        per_page: DEFAULT_PAGE_SIZE,
        search: search || undefined,
        status: status !== "all" ? status : undefined,
        category_id: categoryId !== "all" ? categoryId : undefined,
        assigned_advocate_id: advocateId || undefined,
      }),
  });

  const meta = data ? pageFromMeta(data.meta) : { pageCount: 1, total: 0 };

  return (
    <div className="space-y-5">
      <PageHeader
        breadcrumbs={[{ label: "Matters" }]}
        title="All matters"
        description="Track civil, corporate, and advisory work."
        action={
          <PermissionGuard permission="matters.create">
            <Button asChild size="sm">
              <Link href="/matters/new">
                <Plus className="h-4 w-4" />
                New matter
              </Link>
            </Button>
          </PermissionGuard>
        }
      />

      <SearchToolbar onDebouncedSearch={onDebouncedSearch} placeholder="Search matters…">
        <Select value={status} onValueChange={(v) => { setStatus(v); setPageIndex(0); }}>
          <SelectTrigger className="w-[130px] bg-card">
            <SelectValue placeholder="Status" />
          </SelectTrigger>
          <SelectContent>
            <SelectItem value="all">All status</SelectItem>
            <SelectItem value="open">Open</SelectItem>
            <SelectItem value="closed">Closed</SelectItem>
            <SelectItem value="pending">Pending</SelectItem>
          </SelectContent>
        </Select>
        <Select value={categoryId} onValueChange={(v) => { setCategoryId(v); setPageIndex(0); }}>
          <SelectTrigger className="w-[160px] bg-card">
            <SelectValue placeholder="Category" />
          </SelectTrigger>
          <SelectContent>
            <SelectItem value="all">All categories</SelectItem>
            {categories.map((c) => (
              <SelectItem key={c.id} value={String(c.id)}>
                {c.name}
              </SelectItem>
            ))}
          </SelectContent>
        </Select>
        <input
          type="number"
          placeholder="Advocate ID"
          value={advocateId}
          onChange={(e) => {
            setAdvocateId(e.target.value);
            setPageIndex(0);
          }}
          className="h-10 w-32 rounded-md border border-border bg-card px-3 text-sm"
        />
      </SearchToolbar>

      <DataTable
        columns={columns}
        data={data?.data ?? []}
        pageIndex={pageIndex}
        pageCount={meta.pageCount}
        total={meta.total}
        onPageChange={setPageIndex}
        isLoading={isLoading}
        emptyTitle="No matters created yet."
        emptyDescription="Create a matter for an existing client to continue."
      />
    </div>
  );
}