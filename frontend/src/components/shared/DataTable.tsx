"use client";

import { ChevronLeft, ChevronRight } from "lucide-react";
import { Button } from "@/components/ui/button";
import { LoadingSkeleton } from "@/components/shared/LoadingSkeleton";
import { EmptyState } from "@/components/shared/EmptyState";
import { DEFAULT_PAGE_SIZE } from "@/lib/api/query";
import { cn } from "@/lib/utils";

export type DataTableColumn<TData> = {
  id?: string;
  accessorKey?: keyof TData & string;
  header: React.ReactNode;
  cell?: (ctx: { row: { original: TData } }) => React.ReactNode;
};

interface DataTableProps<TData> {
  columns: DataTableColumn<TData>[];
  data: TData[];
  pageIndex: number;
  pageCount: number;
  total?: number;
  pageSize?: number;
  onPageChange: (pageIndex: number) => void;
  onRowClick?: (row: TData) => void;
  isLoading?: boolean;
  emptyTitle?: string;
  emptyDescription?: string;
  className?: string;
}

export function DataTable<TData>({
  columns,
  data,
  pageIndex,
  pageCount,
  total,
  pageSize = DEFAULT_PAGE_SIZE,
  onPageChange,
  onRowClick,
  isLoading,
  emptyTitle = "No records found",
  emptyDescription,
  className,
}: DataTableProps<TData>) {
  const getCellValue = (row: TData, key?: keyof TData & string) => {
    if (!key) return null;
    const value = row[key];
    return value == null ? "—" : String(value);
  };

  return (
    <div className={cn("overflow-hidden rounded-lg border border-border bg-card shadow-none", className)}>
      <div className="overflow-x-auto">
        <table className="w-full text-sm">
          <thead>
            <tr className="border-b border-border bg-warm-secondary/60">
              {columns.map((column, index) => (
                <th
                  key={column.id ?? column.accessorKey ?? index}
                  className="h-11 px-4 text-left text-xs font-semibold uppercase tracking-wide text-muted"
                >
                  {column.header}
                </th>
              ))}
            </tr>
          </thead>
          <tbody>
            {isLoading ? (
              <tr>
                <td colSpan={columns.length} className="p-4">
                  <LoadingSkeleton rows={6} />
                </td>
              </tr>
            ) : data.length === 0 ? (
              <tr>
                <td colSpan={columns.length} className="p-4">
                  <EmptyState title={emptyTitle} description={emptyDescription} />
                </td>
              </tr>
            ) : (
              data.map((row, rowIndex) => (
                <tr
                  key={rowIndex}
                  className={cn(
                    "border-b border-border last:border-0 hover:bg-warm-secondary/30 transition-colors",
                    onRowClick ? "cursor-pointer" : null
                  )}
                  onClick={onRowClick ? () => onRowClick(row) : undefined}
                >
                  {columns.map((column, colIndex) => (
                    <td
                      key={column.id ?? column.accessorKey ?? colIndex}
                      className="h-12 px-4 py-2.5 align-middle text-body"
                    >
                      {column.cell
                        ? column.cell({ row: { original: row } })
                        : getCellValue(row, column.accessorKey)}
                    </td>
                  ))}
                </tr>
              ))
            )}
          </tbody>
        </table>
      </div>
      {!isLoading && pageCount > 1 ? (
        <div className="flex items-center justify-between gap-2 border-t border-border px-4 py-3">
          <p className="text-xs text-muted">
            Page {pageIndex + 1} of {pageCount}
            {total !== undefined ? ` · ${total} total` : ""}
            {pageSize ? "" : ""}
          </p>
          <div className="flex gap-2">
            <Button
              type="button"
              variant="outline"
              size="sm"
              disabled={pageIndex <= 0}
              onClick={() => onPageChange(pageIndex - 1)}
            >
              <ChevronLeft className="h-4 w-4" />
              Prev
            </Button>
            <Button
              type="button"
              variant="outline"
              size="sm"
              disabled={pageIndex >= pageCount - 1}
              onClick={() => onPageChange(pageIndex + 1)}
            >
              Next
              <ChevronRight className="h-4 w-4" />
            </Button>
          </div>
        </div>
      ) : null}
    </div>
  );
}