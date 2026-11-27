"use client";

import { useQuery } from "@tanstack/react-query";
import Link from "next/link";
import { useState } from "react";
import { format, parseISO, isValid } from "date-fns";
import { toast } from "sonner";
import { PageHeader } from "@/components/layout/PageHeader";
import { DataTable, type DataTableColumn } from "@/components/shared/DataTable";
import { MatterSelector } from "@/components/shared/MatterSelector";
import { StatusBadge } from "@/components/shared/StatusBadge";
import {
  createLegalDeadline,
  fetchLegalDeadlines,
  isDeadlinesNotFound,
} from "@/lib/api/deadlines";
import { DEFAULT_PAGE_SIZE, pageFromMeta } from "@/lib/api/query";
import { ApiError } from "@/lib/api/client";
import { useMutation, useQueryClient } from "@tanstack/react-query";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Textarea } from "@/components/ui/textarea";
import { Badge } from "@/components/ui/badge";
import type { LegalDeadline } from "@/types/api";

function fmtDeadline(value: string) {
  try {
    const d = parseISO(value);
    return isValid(d) ? format(d, "dd MMM yyyy") : value;
  } catch {
    return value;
  }
}

const columns: DataTableColumn<LegalDeadline>[] = [
  {
    accessorKey: "title",
    header: "Deadline",
    cell: ({ row }) => (
      <span className="font-medium text-heading">{row.original.title}</span>
    ),
  },
  {
    accessorKey: "deadline_at",
    header: "Date",
    cell: ({ row }) => fmtDeadline(row.original.deadline_at),
  },
  {
    accessorKey: "deadline_type",
    header: "Type",
    cell: ({ row }) => row.original.deadline_type ?? "—",
  },
  {
    accessorKey: "status",
    header: "Status",
    cell: ({ row }) =>
      row.original.status ? (
        <StatusBadge status={row.original.status} />
      ) : (
        "—"
      ),
  },
  {
    id: "matter",
    header: "Matter",
    cell: ({ row }) =>
      row.original.matter_id ? (
        <Link
          href={`/matters/${row.original.matter_id}`}
          className="hover:text-antique-gold"
        >
          {row.original.matter?.title ?? `#${row.original.matter_id}`}
        </Link>
      ) : (
        "—"
      ),
  },
];

export default function DeadlinesPage() {
  const [pageIndex, setPageIndex] = useState(0);
  const [matterId, setMatterId] = useState<number | null>(null);
  const [title, setTitle] = useState("");
  const [deadlineAt, setDeadlineAt] = useState("");
  const [deadlineType, setDeadlineType] = useState("");
  const [notes, setNotes] = useState("");
  const queryClient = useQueryClient();

  const { data, isLoading, error, isError } = useQuery({
    queryKey: ["legal-deadlines", pageIndex],
    queryFn: () =>
      fetchLegalDeadlines({
        page: pageIndex + 1,
        per_page: DEFAULT_PAGE_SIZE,
      }),
    retry: (count, err) => !(err instanceof ApiError && err.status === 401) && count < 1,
  });

  const mutation = useMutation({
    mutationFn: () =>
      createLegalDeadline({
        matter_id: matterId,
        title,
        deadline_at: deadlineAt,
        deadline_type: deadlineType || null,
        notes: notes || null,
      }),
    onSuccess: () => {
      toast.success("Deadline registered");
      setTitle("");
      setDeadlineAt("");
      setDeadlineType("");
      setNotes("");
      queryClient.invalidateQueries({ queryKey: ["legal-deadlines"] });
    },
    onError: (err) => {
      if (err instanceof ApiError) toast.error(err.message);
      else toast.error("Could not save deadline");
    },
  });

  const meta = data ? pageFromMeta(data.meta) : { pageCount: 1, total: 0 };

  return (
    <div className="space-y-8">
      <PageHeader
        title="Legal deadline register"
        description="Limitation, filing, and compliance dates across matters."
        action={
          <Button variant="outline" asChild>
            <Link href="/tasks">Back to tasks</Link>
          </Button>
        }
      />

      {isError && !isDeadlinesNotFound(error) ? (
        <Badge variant="warning">Could not reach legal deadlines API.</Badge>
      ) : null}

      <form
        onSubmit={(e) => {
          e.preventDefault();
          if (!title || !deadlineAt) {
            toast.error("Title and date required");
            return;
          }
          mutation.mutate();
        }}
        className="grid gap-4 rounded-lg border border-border bg-card p-6 md:grid-cols-2"
      >
        <div className="md:col-span-2 space-y-2">
          <Label>Title</Label>
          <Input value={title} onChange={(e) => setTitle(e.target.value)} />
        </div>
        <div className="space-y-2">
          <Label>Deadline date</Label>
          <Input
            type="date"
            value={deadlineAt}
            onChange={(e) => setDeadlineAt(e.target.value)}
          />
        </div>
        <div className="space-y-2">
          <Label>Type</Label>
          <Input
            placeholder="Limitation / filing / reply…"
            value={deadlineType}
            onChange={(e) => setDeadlineType(e.target.value)}
          />
        </div>
        <div className="md:col-span-2 space-y-2">
          <Label>Matter</Label>
          <MatterSelector value={matterId} onChange={(id) => setMatterId(id)} />
        </div>
        <div className="md:col-span-2 space-y-2">
          <Label>Notes</Label>
          <Textarea value={notes} onChange={(e) => setNotes(e.target.value)} rows={2} />
        </div>
        <div className="md:col-span-2">
          <Button type="submit" disabled={mutation.isPending}>
            {mutation.isPending ? "Saving…" : "Add deadline"}
          </Button>
        </div>
      </form>

      <DataTable
        columns={columns}
        data={data?.data ?? []}
        pageIndex={pageIndex}
        pageCount={meta.pageCount}
        total={meta.total}
        onPageChange={setPageIndex}
        isLoading={isLoading}
        emptyTitle="No deadlines"
        emptyDescription="Register a legal deadline above."
      />
    </div>
  );
}