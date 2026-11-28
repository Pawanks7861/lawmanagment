"use client";

import { useQuery } from "@tanstack/react-query";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { Plus } from "lucide-react";
import { useMemo, useState } from "react";
import { PageHeader } from "@/components/layout/PageHeader";
import { DataTable, type DataTableColumn } from "@/components/shared/DataTable";
import { SearchToolbar } from "@/components/shared/SearchToolbar";
import { StatusBadge } from "@/components/shared/StatusBadge";
import { ClientSelector } from "@/components/shared/ClientSelector";
import { fetchInvoices } from "@/lib/api/finance";
import { DEFAULT_PAGE_SIZE, pageFromMeta } from "@/lib/api/query";
import { formatInr } from "@/lib/utils";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from "@/components/ui/select";
import type { Invoice } from "@/types/api";

const STATUS_OPTIONS = [
  { value: "all", label: "All statuses" },
  { value: "draft", label: "Draft" },
  { value: "finalized", label: "Finalized" },
  { value: "partially_paid", label: "Partially Paid" },
  { value: "paid", label: "Paid" },
  { value: "void", label: "Void" },
];

const columns: DataTableColumn<Invoice>[] = [
  {
    accessorKey: "invoice_number",
    header: "Invoice",
    cell: ({ row }) => (
      <Link
        href={`/fees/invoices/${row.original.id}`}
        className="font-medium text-heading hover:text-antique-gold"
      >
        {row.original.invoice_number}
      </Link>
    ),
  },
  {
    accessorKey: "client",
    header: "Client",
    cell: ({ row }) => row.original.client?.name ?? "—",
  },
  {
    accessorKey: "invoice_date",
    header: "Date",
    cell: ({ row }) => row.original.invoice_date ?? "—",
  },
  {
    accessorKey: "status",
    header: "Status",
    cell: ({ row }) => <StatusBadge status={row.original.status} />,
  },
  {
    accessorKey: "total_amount",
    header: "Total",
    cell: ({ row }) => formatInr(row.original.total_amount),
  },
  {
    accessorKey: "outstanding_amount",
    header: "Outstanding",
    cell: ({ row }) => formatInr(row.original.outstanding_amount),
  },
];

export default function InvoicesPage() {
  const router = useRouter();
  const [pageIndex, setPageIndex] = useState(0);
  const [search, setSearch] = useState("");
  const [status, setStatus] = useState("all");
  const [clientId, setClientId] = useState<number | null>(null);
  const [dateFrom, setDateFrom] = useState("");
  const [dateTo, setDateTo] = useState("");

  const queryParams = useMemo(
    () => ({
      page: pageIndex + 1,
      per_page: DEFAULT_PAGE_SIZE,
      ...(search ? { search } : {}),
      ...(status !== "all" ? { status } : {}),
      ...(clientId ? { client_id: clientId } : {}),
      ...(dateFrom ? { date_from: dateFrom } : {}),
      ...(dateTo ? { date_to: dateTo } : {}),
    }),
    [pageIndex, search, status, clientId, dateFrom, dateTo]
  );

  const { data, isLoading } = useQuery({
    queryKey: ["invoices", queryParams],
    queryFn: () => fetchInvoices(queryParams),
  });
  const meta = data ? pageFromMeta(data.meta) : { pageCount: 1, total: 0 };

  return (
    <div className="space-y-6">
      <PageHeader
        title="Invoices"
        description="Create bills, finalize invoices, and track outstanding balances."
        action={
          <div className="flex flex-wrap items-center gap-2">
            <Button asChild variant="outline" size="sm">
              <Link href="/fees">Fee dashboard</Link>
            </Button>
            <Button asChild size="sm" className="bg-antique-gold text-white hover:bg-hover-gold">
              <Link href="/fees/invoices/new">
                <Plus className="mr-1 h-4 w-4" />
                Create Invoice
              </Link>
            </Button>
          </div>
        }
      />

      <SearchToolbar
        onDebouncedSearch={(value) => {
          setPageIndex(0);
          setSearch(value);
        }}
        placeholder="Search invoice number or client…"
      >
        <Select
          value={status}
          onValueChange={(value) => {
            setPageIndex(0);
            setStatus(value);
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
          <ClientSelector
            value={clientId}
            onChange={(id) => {
              setPageIndex(0);
              setClientId(id);
            }}
            placeholder="Filter by client"
          />
        </div>
        <Input
          type="date"
          className="w-[150px]"
          value={dateFrom}
          onChange={(e) => {
            setPageIndex(0);
            setDateFrom(e.target.value);
          }}
          aria-label="From date"
        />
        <Input
          type="date"
          className="w-[150px]"
          value={dateTo}
          onChange={(e) => {
            setPageIndex(0);
            setDateTo(e.target.value);
          }}
          aria-label="To date"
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
        onRowClick={(invoice) => router.push(`/fees/invoices/${invoice.id}`)}
        emptyTitle="No invoices created yet."
        emptyDescription="Create your first draft invoice for a client engagement."
      />
    </div>
  );
}
