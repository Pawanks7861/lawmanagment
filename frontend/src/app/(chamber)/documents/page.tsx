"use client";

import { useQuery } from "@tanstack/react-query";
import Link from "next/link";
import { useSearchParams } from "next/navigation";
import { useCallback, useState } from "react";
import { FileStack, Upload } from "lucide-react";
import { DocumentUploadDrawer } from "@/components/documents/DocumentUploadDrawer";
import { PageHeader } from "@/components/layout/PageHeader";
import { DataTable, type DataTableColumn } from "@/components/shared/DataTable";
import { SearchToolbar } from "@/components/shared/SearchToolbar";
import { MatterSelector } from "@/components/shared/MatterSelector";
import { fetchDocuments } from "@/lib/api/documents";
import { DEFAULT_PAGE_SIZE, pageFromMeta } from "@/lib/api/query";
import { formatFileSize } from "@/lib/utils";
import { Button } from "@/components/ui/button";
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from "@/components/ui/select";
import { StatusBadge } from "@/components/shared/StatusBadge";
import { DOCUMENT_CATEGORIES, type DocumentRecord } from "@/types/api";

const columns: DataTableColumn<DocumentRecord>[] = [
  {
    accessorKey: "title",
    header: "Document",
    cell: ({ row }) => (
      <Link
        href={`/documents/${row.original.id}`}
        className="font-medium text-heading hover:text-antique-gold"
      >
        {row.original.title}
      </Link>
    ),
  },
  {
    accessorKey: "category",
    header: "Category",
    cell: ({ row }) => (
      <span className="capitalize text-muted">{row.original.category?.toString().replace(/_/g, " ")}</span>
    ),
  },
  {
    accessorKey: "original_filename",
    header: "File",
    cell: ({ row }) => (
      <span className="text-muted truncate max-w-[180px] inline-block">
        {row.original.original_filename ?? "—"}
      </span>
    ),
  },
  {
    accessorKey: "file_size",
    header: "Size",
    cell: ({ row }) => formatFileSize(row.original.file_size),
  },
  {
    accessorKey: "versions_count",
    header: "Versions",
    cell: ({ row }) => row.original.versions_count ?? 1,
  },
  {
    accessorKey: "scan_status",
    header: "Scan",
    cell: ({ row }) => <StatusBadge kind="scan" status={row.original.scan_status} />,
  },
];

export default function DocumentsPage() {
  const searchParams = useSearchParams();
  const [pageIndex, setPageIndex] = useState(0);
  const [search, setSearch] = useState(() => searchParams.get("search") ?? "");
  const [category, setCategory] = useState("all");
  const initialMatterParam = searchParams.get("matter_id");
  const [matterId, setMatterId] = useState<number | null>(() => {
    if (!initialMatterParam) return null;
    const parsed = Number(initialMatterParam);
    return Number.isFinite(parsed) ? parsed : null;
  });
  const [uploadOpen, setUploadOpen] = useState(false);

  const onDebouncedSearch = useCallback((value: string) => {
    setSearch(value);
    setPageIndex(0);
  }, []);

  const { data, isLoading } = useQuery({
    queryKey: ["documents", pageIndex, search, category, matterId],
    queryFn: () =>
      fetchDocuments({
        page: pageIndex + 1,
        per_page: DEFAULT_PAGE_SIZE,
        search: search || undefined,
        category: category !== "all" ? category : undefined,
        matter_id: matterId ?? undefined,
      }),
  });

  const meta = data ? pageFromMeta(data.meta) : { pageCount: 1, total: 0 };

  return (
    <div className="space-y-6">
      <PageHeader
        title="Documents"
        description="Pleadings, evidence, and chamber file room."
        action={
          <div className="flex flex-wrap gap-2">
            <Button asChild variant="outline">
              <Link href="/documents/generated">Generated drafts</Link>
            </Button>
            <Button asChild variant="outline">
              <Link href="/documents/templates">
                <FileStack className="h-4 w-4" />
                Templates
              </Link>
            </Button>
            <Button onClick={() => setUploadOpen(true)}>
              <Upload className="h-4 w-4" />
              Upload
            </Button>
          </div>
        }
      />

      <SearchToolbar onDebouncedSearch={onDebouncedSearch} placeholder="Search title or filename…">
        <Select value={category} onValueChange={(v) => { setCategory(v); setPageIndex(0); }}>
          <SelectTrigger className="w-[160px] bg-card">
            <SelectValue placeholder="Category" />
          </SelectTrigger>
          <SelectContent>
            <SelectItem value="all">All categories</SelectItem>
            {DOCUMENT_CATEGORIES.map((c) => (
              <SelectItem key={c} value={c} className="capitalize">
                {c.replace(/_/g, " ")}
              </SelectItem>
            ))}
          </SelectContent>
        </Select>
        <div className="min-w-[200px]">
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
        onPageChange={setPageIndex}
        total={meta.total}
        emptyTitle="No documents uploaded yet."
        emptyDescription="Upload a file or generate a draft from templates."
      />

      <DocumentUploadDrawer open={uploadOpen} onOpenChange={setUploadOpen} />
    </div>
  );
}