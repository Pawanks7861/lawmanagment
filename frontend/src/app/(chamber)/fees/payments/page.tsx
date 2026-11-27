"use client";

import { useQuery } from "@tanstack/react-query";
import Link from "next/link";
import { useMemo, useState } from "react";
import { toast } from "sonner";
import { PageHeader } from "@/components/layout/PageHeader";
import { ClientSelector } from "@/components/shared/ClientSelector";
import { DataTable, type DataTableColumn } from "@/components/shared/DataTable";
import { SearchToolbar } from "@/components/shared/SearchToolbar";
import { fetchPayments } from "@/lib/api/finance";
import { pdfExports } from "@/lib/api/exports";
import { DEFAULT_PAGE_SIZE, pageFromMeta } from "@/lib/api/query";
import { formatInr } from "@/lib/utils";
import { Button } from "@/components/ui/button";
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from "@/components/ui/select";
import type { Payment } from "@/types/api";

const METHOD_OPTIONS = [
  { value: "all", label: "All methods" },
  { value: "cash", label: "Cash" },
  { value: "upi", label: "UPI" },
  { value: "bank_transfer", label: "Bank transfer" },
  { value: "cheque", label: "Cheque" },
  { value: "other", label: "Other" },
];

export default function PaymentsPage() {
  const [pageIndex, setPageIndex] = useState(0);
  const [clientId, setClientId] = useState<number | null>(null);
  const [method, setMethod] = useState("all");

  const queryParams = useMemo(
    () => ({
      page: pageIndex + 1,
      per_page: DEFAULT_PAGE_SIZE,
      ...(clientId ? { client_id: clientId } : {}),
      ...(method !== "all" ? { payment_method: method } : {}),
    }),
    [pageIndex, clientId, method]
  );

  const { data, isLoading } = useQuery({
    queryKey: ["payments", queryParams],
    queryFn: () => fetchPayments(queryParams),
  });
  const meta = data ? pageFromMeta(data.meta) : { pageCount: 1, total: 0 };

  const columns: DataTableColumn<Payment>[] = [
    {
      accessorKey: "payment_number",
      header: "Payment #",
      cell: ({ row }) => (
        <div>
          <p className="font-medium text-heading">{row.original.payment_number}</p>
          {row.original.receipt_number ? (
            <p className="text-xs text-muted">Receipt {row.original.receipt_number}</p>
          ) : null}
        </div>
      ),
    },
    {
      accessorKey: "payment_date",
      header: "Date",
      cell: ({ row }) => row.original.payment_date ?? "—",
    },
    {
      accessorKey: "client",
      header: "Client",
      cell: ({ row }) => row.original.client?.name ?? "—",
    },
    {
      accessorKey: "allocations",
      header: "Invoice(s)",
      cell: ({ row }) => {
        const allocations = row.original.allocations ?? [];
        if (!allocations.length) return "Unallocated";
        return allocations
          .map((a) => a.invoice?.invoice_number ?? `#${a.invoice_id}`)
          .join(", ");
      },
    },
    {
      accessorKey: "payment_method",
      header: "Method",
      cell: ({ row }) => row.original.payment_method?.replaceAll("_", " ") ?? "—",
    },
    {
      accessorKey: "reference",
      header: "Reference",
      cell: ({ row }) => row.original.reference ?? "—",
    },
    {
      accessorKey: "amount",
      header: "Amount",
      cell: ({ row }) => formatInr(row.original.amount),
    },
    {
      id: "actions",
      header: "",
      cell: ({ row }) => (
        <Button
          size="sm"
          variant="outline"
          onClick={() =>
            pdfExports
              .paymentReceipt(row.original.id)
              .catch((err: Error) => toast.error(err.message))
          }
        >
          Receipt
        </Button>
      ),
    },
  ];

  return (
    <div className="space-y-6">
      <PageHeader
        title="Payments"
        description="Receipts allocated to invoices. Record payments from an invoice detail page."
        action={
          <div className="flex flex-wrap gap-2">
            <Button asChild variant="outline" size="sm">
              <Link href="/fees">Fee dashboard</Link>
            </Button>
            <Button asChild size="sm" className="bg-antique-gold text-white hover:bg-hover-gold">
              <Link href="/fees/invoices">Go to invoices</Link>
            </Button>
          </div>
        }
      />

      <SearchToolbar>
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
        <Select
          value={method}
          onValueChange={(value) => {
            setPageIndex(0);
            setMethod(value);
          }}
        >
          <SelectTrigger className="w-[180px]">
            <SelectValue placeholder="Method" />
          </SelectTrigger>
          <SelectContent>
            {METHOD_OPTIONS.map((option) => (
              <SelectItem key={option.value} value={option.value}>
                {option.label}
              </SelectItem>
            ))}
          </SelectContent>
        </Select>
      </SearchToolbar>

      <DataTable
        columns={columns}
        data={data?.data ?? []}
        isLoading={isLoading}
        pageIndex={pageIndex}
        pageCount={meta.pageCount}
        total={meta.total}
        onPageChange={setPageIndex}
        emptyTitle="No payments yet"
        emptyDescription="Open a finalized invoice and use Record payment."
      />
    </div>
  );
}
