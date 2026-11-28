"use client";

import { useQuery } from "@tanstack/react-query";
import Link from "next/link";
import { useState } from "react";
import { PageHeader } from "@/components/layout/PageHeader";
import { DataTable, type DataTableColumn } from "@/components/shared/DataTable";
import { fetchFeeAgreements } from "@/lib/api/finance";
import { DEFAULT_PAGE_SIZE, pageFromMeta } from "@/lib/api/query";
import { formatInr } from "@/lib/utils";
import { Button } from "@/components/ui/button";
import { StatusBadge } from "@/components/shared/StatusBadge";
import type { FeeAgreement } from "@/types/api";

const columns: DataTableColumn<FeeAgreement>[] = [
  { accessorKey: "title", header: "Agreement" },
  {
    accessorKey: "matter",
    header: "Matter",
    cell: ({ row }) => row.original.matter?.title ?? "—",
  },
  {
    accessorKey: "amount",
    header: "Amount",
    cell: ({ row }) => formatInr(row.original.amount),
  },
  {
    accessorKey: "status",
    header: "Status",
    cell: ({ row }) => <StatusBadge status={row.original.status} />,
  },
];

export default function FeeAgreementsPage() {
  const [pageIndex, setPageIndex] = useState(0);
  const { data, isLoading } = useQuery({
    queryKey: ["fee-agreements", pageIndex],
    queryFn: () => fetchFeeAgreements({ page: pageIndex + 1, per_page: DEFAULT_PAGE_SIZE }),
  });
  const meta = data ? pageFromMeta(data.meta) : { pageCount: 1, total: 0 };

  return (
    <div className="space-y-6">
      <PageHeader
        title="Fee agreements"
        description="Retainers and fee arrangements by matter."
        action={
          <Button asChild variant="outline" size="sm">
            <Link href="/fees">Fee dashboard</Link>
          </Button>
        }
      />
      <DataTable
        columns={columns}
        data={data?.data ?? []}
        isLoading={isLoading}
        pageIndex={pageIndex}
        pageCount={meta.pageCount}
        total={meta.total}
        onPageChange={setPageIndex}
      />
    </div>
  );
}