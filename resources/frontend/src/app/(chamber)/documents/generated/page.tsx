"use client";

import { useQuery } from "@tanstack/react-query";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { useMemo, useState } from "react";
import { PageHeader } from "@/components/layout/PageHeader";
import { DataTable, type DataTableColumn } from "@/components/shared/DataTable";
import { MatterSelector } from "@/components/shared/MatterSelector";
import { SearchToolbar } from "@/components/shared/SearchToolbar";
import { StatusBadge } from "@/components/shared/StatusBadge";
import { fetchGeneratedDocuments } from "@/lib/api/documents";
import { DEFAULT_PAGE_SIZE, pageFromMeta } from "@/lib/api/query";
import { Button } from "@/components/ui/button";
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from "@/components/ui/select";
import type { GeneratedDocumentDraft } from "@/types/api";

const STATUS_OPTIONS = [
  { value: "all", label: "All statuses" },
  { value: "draft", label: "Draft" },
  { value: "pending_review", label: "Pending review" },
  { value: "approved", label: "Approved" },
  { value: "published", label: "Published" },
  { value: "archived", label: "Archived" },
];

export default function GeneratedDraftsPage() {
  const router = useRouter();
  const [pageIndex, setPageIndex] = useState(0);
  const [search, setSearch] = useState("");
  const [status, setStatus] = useState("all");
  const [matterId, setMatterId] = useState<number | null>(null);

  const queryParams = useMemo(
    () => ({
      page: pageIndex + 1,
      per_page: DEFAULT_PAGE_SIZE,
      ...(search ? { search } : {}),
      ...(status !== "all" ? { status } : {}),
      ...(matterId ? { matter_id: matterId } : {}),
    }),
    [pageIndex, search, status, matterId]
  );

  const { data, isLoading } = useQuery({
    queryKey: ["generated-documents", queryParams],
    queryFn: () => fetchGeneratedDocuments(queryParams),
  });
  const meta = data ? pageFromMeta(data.meta) : { pageCount: 1, total: 0 };

  const columns: DataTableColumn<GeneratedDocumentDraft>[] = [
    {
      accessorKey: "title",
      header: "Document",
      cell: ({ row }) => (
        <Link
          href={`/documents/generated/${row.original.id}`}
          className="font-medium text-heading hover:text-antique-gold"
        >
          {row.original.title}
        </Link>
      ),
    },
    {
      accessorKey: "matter",
      header: "Matter",
      cell: ({ row }) =>
        row.original.matter
          ? `${row.original.matter.matter_number} · ${row.original.matter.client?.name ?? row.original.matter.title}`
          : "—",
    },
    {
      accessorKey: "template",
      header: "Template",
      cell: ({ row }) => row.original.template?.name ?? "—",
    },
    {
      accessorKey: "generator",
      header: "Created by",
      cell: ({ row }) => row.original.generator?.name ?? "—",
    },
    {
      accessorKey: "status",
      header: "Status",
      cell: ({ row }) => <StatusBadge status={row.original.status} />,
    },
    {
      accessorKey: "updated_at",
      header: "Updated",
      cell: ({ row }) =>
        row.original.updated_at
          ? new Date(row.original.updated_at).toLocaleString("en-IN")
          : "—",
    },
  ];

  return (
    <div className="space-y-6">
      <PageHeader
        title="Generated drafts"
        description="Internal drafts created from document templates. Not visible in the client portal."
        action={
          <div className="flex flex-wrap gap-2">
            <Button asChild variant="outline" size="sm">
              <Link href="/documents">Uploaded documents</Link>
            </Button>
            <Button asChild size="sm" className="bg-antique-gold text-white hover:bg-hover-gold">
              <Link href="/documents/templates">Use a template</Link>
            </Button>
          </div>
        }
      />

      <SearchToolbar
        onDebouncedSearch={(value) => {
          setSearch(value);
          setPageIndex(0);
        }}
        placeholder="Search title, matter, or template…"
      >
        <Select
          value={status}
          onValueChange={(value) => {
            setStatus(value);
            setPageIndex(0);
          }}
        >
          <SelectTrigger className="w-[180px]">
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
        <div className="w-[220px]">
          <MatterSelector
            value={matterId}
            onChange={(id) => {
              setMatterId(id);
              setPageIndex(0);
            }}
            placeholder="Filter by matter"
          />
        </div>
      </SearchToolbar>

      <DataTable
        columns={columns}
        data={data?.data ?? []}
        isLoading={isLoading}
        pageIndex={pageIndex}
        pageCount={meta.pageCount}
        total={meta.total}
        onPageChange={setPageIndex}
        onRowClick={(row) => router.push(`/documents/generated/${row.id}`)}
        emptyTitle="No generated drafts"
        emptyDescription="Open Document Templates, select Legal Notice, and generate a draft."
      />
    </div>
  );
}
