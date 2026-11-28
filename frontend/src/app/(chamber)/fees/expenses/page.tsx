"use client";

import { useQuery } from "@tanstack/react-query";
import Link from "next/link";
import { useState } from "react";
import { PageHeader } from "@/components/layout/PageHeader";
import { DataTable, type DataTableColumn } from "@/components/shared/DataTable";
import { fetchMatterExpenses } from "@/lib/api/finance";
import { DEFAULT_PAGE_SIZE, pageFromMeta } from "@/lib/api/query";
import { formatInr } from "@/lib/utils";
import { Button } from "@/components/ui/button";
import type { MatterExpense } from "@/types/api";

const columns: DataTableColumn<MatterExpense>[] = [
  { accessorKey: "description", header: "Description" },
  {
    accessorKey: "matter",
    header: "Matter",
    cell: ({ row }) => row.original.matter?.title ?? "—",
  },
  { accessorKey: "category", header: "Category" },
  {
    accessorKey: "amount",
    header: "Amount",
    cell: ({ row }) => formatInr(row.original.amount),
  },
];

export default function MatterExpensesPage() {
  const [pageIndex, setPageIndex] = useState(0);
  const { data, isLoading } = useQuery({
    queryKey: ["matter-expenses", pageIndex],
    queryFn: () => fetchMatterExpenses({ page: pageIndex + 1, per_page: DEFAULT_PAGE_SIZE }),
  });
  const meta = data ? pageFromMeta(data.meta) : { pageCount: 1, total: 0 };

  return (
    <div className="space-y-6">
      <PageHeader
        title="Matter expenses"
        description="Disbursements and court fees."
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