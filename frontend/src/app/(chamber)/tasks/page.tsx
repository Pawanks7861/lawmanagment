"use client";

import { useQuery } from "@tanstack/react-query";
import Link from "next/link";
import { useMemo, useState } from "react";
import { LayoutGrid, List as ListIcon, Plus } from "lucide-react";
import { format, parseISO, isValid, isPast, isToday } from "date-fns";
import { PageHeader } from "@/components/layout/PageHeader";
import { DataTable, type DataTableColumn } from "@/components/shared/DataTable";
import { StatusBadge } from "@/components/shared/StatusBadge";
import { fetchTasks, isTasksNotFound } from "@/lib/api/tasks";
import { DEFAULT_PAGE_SIZE, pageFromMeta } from "@/lib/api/query";
import { ApiError } from "@/lib/api/client";
import { Button } from "@/components/ui/button";
import { Badge } from "@/components/ui/badge";
import { Tabs, TabsList, TabsTrigger } from "@/components/ui/tabs";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import type { Task } from "@/types/api";

type TabScope = "my" | "chamber" | "overdue" | "today";

function fmtDue(value?: string | null) {
  if (!value) return "—";
  try {
    const d = parseISO(value);
    return isValid(d) ? format(d, "dd MMM yyyy") : value;
  } catch {
    return value;
  }
}

const columns: DataTableColumn<Task>[] = [
  {
    accessorKey: "title",
    header: "Task",
    cell: ({ row }) => (
      <Link
        href={`/tasks/${row.original.id}`}
        className="font-medium text-heading hover:text-antique-gold"
      >
        {row.original.title}
      </Link>
    ),
  },
  {
    accessorKey: "due_at",
    header: "Due",
    cell: ({ row }) => fmtDue(row.original.due_at),
  },
  {
    accessorKey: "status",
    header: "Status",
    cell: ({ row }) => <StatusBadge status={row.original.status} />,
  },
  {
    id: "matter",
    header: "Matter",
    cell: ({ row }) =>
      row.original.matter?.title ??
      (row.original.matter_id ? `#${row.original.matter_id}` : "—"),
  },
  {
    id: "assignee",
    header: "Assignee",
    cell: ({ row }) => row.original.assignee?.name ?? "—",
  },
];

const kanbanColumns: { key: string; title: string }[] = [
  { key: "pending", title: "To Do" },
  { key: "in_progress", title: "In progress" },
  { key: "blocked", title: "Blocked" },
  { key: "completed", title: "Done" },
  { key: "cancelled", title: "Cancelled" },
];

export default function TasksPage() {
  const [pageIndex, setPageIndex] = useState(0);
  const [tab, setTab] = useState<TabScope>("my");
  const [viewMode, setViewMode] = useState<"list" | "kanban">("list");

  const queryParams = useMemo(() => {
    const base: Record<string, string | number | undefined> = {
      page: pageIndex + 1,
      per_page: DEFAULT_PAGE_SIZE,
    };
    if (tab === "my") base.scope = "my";
    if (tab === "chamber") base.scope = "chamber";
    if (tab === "overdue") base.overdue = "1";
    if (tab === "today") base.due_today = "1";
    return base;
  }, [pageIndex, tab]);

  const { data, isLoading, error, isError } = useQuery({
    queryKey: ["tasks", queryParams, viewMode],
    queryFn: () => fetchTasks(queryParams),
    retry: (count, err) => !(err instanceof ApiError && err.status === 401) && count < 1,
  });

  const meta = data ? pageFromMeta(data.meta) : { pageCount: 1, total: 0 };

  const filteredClient = useMemo(() => {
    const tasks = data?.data ?? [];
    if (tab === "overdue") {
      return tasks.filter((t) => {
        if (!t.due_at || t.status === "completed" || t.status === "cancelled") return false;
        const d = parseISO(t.due_at);
        return isValid(d) && isPast(d) && !isToday(d);
      });
    }
    if (tab === "today") {
      return tasks.filter((t) => {
        if (!t.due_at) return false;
        const d = parseISO(t.due_at);
        return isValid(d) && isToday(d);
      });
    }
    return tasks;
  }, [data?.data, tab]);

  return (
    <div className="space-y-6">
      <PageHeader
        title="Tasks"
        description="Assignments across the chamber with list or board view."
        action={
          <div className="flex flex-wrap gap-2">
            <Button variant="outline" asChild>
              <Link href="/deadlines">Legal deadlines</Link>
            </Button>
            <Button asChild>
              <Link href="/tasks/new">
                <Plus className="h-4 w-4" />
                New task
              </Link>
            </Button>
          </div>
        }
      />

      {isError && !isTasksNotFound(error) ? (
        <Badge variant="warning">Could not reach tasks API.</Badge>
      ) : null}

      <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <Tabs value={tab} onValueChange={(v) => { setTab(v as TabScope); setPageIndex(0); }}>
          <TabsList className="bg-warm-secondary/60">
            <TabsTrigger value="my">My</TabsTrigger>
            <TabsTrigger value="chamber">Chamber</TabsTrigger>
            <TabsTrigger value="overdue">Overdue</TabsTrigger>
            <TabsTrigger value="today">Due today</TabsTrigger>
          </TabsList>
        </Tabs>
        <div className="flex rounded-lg border border-border p-0.5 bg-card">
          <Button
            type="button"
            size="sm"
            variant={viewMode === "list" ? "secondary" : "ghost"}
            onClick={() => setViewMode("list")}
          >
            <ListIcon className="h-4 w-4" />
            List
          </Button>
          <Button
            type="button"
            size="sm"
            variant={viewMode === "kanban" ? "secondary" : "ghost"}
            onClick={() => setViewMode("kanban")}
          >
            <LayoutGrid className="h-4 w-4" />
            Kanban
          </Button>
        </div>
      </div>

      {viewMode === "list" ? (
        <DataTable
          columns={columns}
          data={filteredClient}
          pageIndex={pageIndex}
          pageCount={meta.pageCount}
          total={meta.total}
          onPageChange={setPageIndex}
          isLoading={isLoading}
          emptyTitle="No tasks"
          emptyDescription="Create a task or switch tab."
        />
      ) : (
        <div className="grid gap-4 md:grid-cols-3">
          {kanbanColumns.map((col) => (
            <Card key={col.key} className="bg-card">
              <CardHeader className="pb-2">
                <CardTitle className="text-sm font-medium text-heading">
                  {col.title}
                </CardTitle>
              </CardHeader>
              <CardContent className="space-y-2">
                {isLoading ? (
                  <p className="text-sm text-muted">Loading…</p>
                ) : (
                  filteredClient
                    .filter((t) => (t.status ?? "pending") === col.key)
                    .map((task) => (
                      <Link
                        key={task.id}
                        href={`/tasks/${task.id}`}
                        className="block rounded-md border border-border bg-warm-secondary/30 p-3 text-sm hover:border-antique-gold/50"
                      >
                        <p className="font-medium text-heading">{task.title}</p>
                        <p className="mt-1 text-xs text-muted">
                          Due {fmtDue(task.due_at)}
                        </p>
                      </Link>
                    ))
                )}
                {!isLoading &&
                filteredClient.filter((t) => (t.status ?? "pending") === col.key)
                  .length === 0 ? (
                  <p className="text-xs text-muted">No cards</p>
                ) : null}
              </CardContent>
            </Card>
          ))}
        </div>
      )}
    </div>
  );
}