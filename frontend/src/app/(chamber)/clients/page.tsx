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
import { fetchClients, isNotFound } from "@/lib/api/clients";
import { DEFAULT_PAGE_SIZE, pageFromMeta } from "@/lib/api/query";
import { ApiError } from "@/lib/api/client";
import { Button } from "@/components/ui/button";
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from "@/components/ui/select";
import { Badge } from "@/components/ui/badge";
import type { Client } from "@/types/api";

const columns: DataTableColumn<Client>[] = [
  {
    accessorKey: "name",
    header: "Client",
    cell: ({ row }) => (
      <Link
        href={`/clients/${row.original.id}`}
        className="font-medium text-heading hover:text-antique-gold"
      >
        {row.original.name}
      </Link>
    ),
  },
  {
    accessorKey: "client_number",
    header: "Number",
  },
  {
    accessorKey: "client_type",
    header: "Type",
    cell: ({ row }) => (
      <span className="capitalize text-muted">{row.original.client_type}</span>
    ),
  },
  {
    accessorKey: "mobile",
    header: "Mobile",
    cell: ({ row }) => row.original.mobile ?? "—",
  },
  {
    accessorKey: "onboarding_status",
    header: "Status",
    cell: ({ row }) => <StatusBadge status={row.original.onboarding_status} />,
  },
];

export default function ClientsPage() {
  const [pageIndex, setPageIndex] = useState(0);
  const [search, setSearch] = useState("");
  const [clientType, setClientType] = useState<string>("all");
  const [status, setStatus] = useState<string>("all");

  const onDebouncedSearch = useCallback((value: string) => {
    setSearch(value);
    setPageIndex(0);
  }, []);

  const { data, isLoading, error, isError } = useQuery({
    queryKey: ["clients", pageIndex, search, clientType, status],
    queryFn: () =>
      fetchClients({
        page: pageIndex + 1,
        per_page: DEFAULT_PAGE_SIZE,
        search: search || undefined,
        client_type: clientType !== "all" ? clientType : undefined,
        status: status !== "all" ? status : undefined,
      }),
    retry: (count, err) => !(err instanceof ApiError && err.status === 401) && count < 1,
  });

  const meta = data ? pageFromMeta(data.meta) : { pageCount: 1, total: 0 };

  return (
    <div className="space-y-5">
      <PageHeader
        breadcrumbs={[{ label: "Clients" }]}
        title="Clients"
        description="Manage client profiles, contacts, and retainers."
        action={
          <PermissionGuard permission="clients.create">
            <Button asChild size="sm">
              <Link href="/clients/new">
                <Plus className="h-4 w-4" />
                New client
              </Link>
            </Button>
          </PermissionGuard>
        }
      />

      {isError && !isNotFound(error) ? (
        <Badge variant="warning">Could not reach clients API — showing empty list.</Badge>
      ) : null}

      <SearchToolbar onDebouncedSearch={onDebouncedSearch} placeholder="Search by name, mobile, email…">
        <Select value={clientType} onValueChange={(v) => { setClientType(v); setPageIndex(0); }}>
          <SelectTrigger className="w-[140px] bg-card">
            <SelectValue placeholder="Type" />
          </SelectTrigger>
          <SelectContent>
            <SelectItem value="all">All types</SelectItem>
            <SelectItem value="individual">Individual</SelectItem>
            <SelectItem value="company">Company</SelectItem>
            <SelectItem value="organization">Organization</SelectItem>
            <SelectItem value="other">Other</SelectItem>
          </SelectContent>
        </Select>
        <Select value={status} onValueChange={(v) => { setStatus(v); setPageIndex(0); }}>
          <SelectTrigger className="w-[130px] bg-card">
            <SelectValue placeholder="Status" />
          </SelectTrigger>
          <SelectContent>
            <SelectItem value="all">All status</SelectItem>
            <SelectItem value="active">Active</SelectItem>
            <SelectItem value="prospect">Prospect</SelectItem>
            <SelectItem value="inactive">Inactive</SelectItem>
          </SelectContent>
        </Select>
      </SearchToolbar>

      <DataTable
        columns={columns}
        data={data?.data ?? []}
        pageIndex={pageIndex}
        pageCount={meta.pageCount}
        total={meta.total}
        onPageChange={setPageIndex}
        isLoading={isLoading}
        emptyTitle="No clients added yet."
        emptyDescription="Add a client to begin matter and case management."
      />
    </div>
  );
}