"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import Link from "next/link";
import { useState } from "react";
import { toast } from "sonner";
import { PageHeader } from "@/components/layout/PageHeader";
import { EmptyState } from "@/components/shared/EmptyState";
import { LoadingSkeleton } from "@/components/shared/LoadingSkeleton";
import { fetchTeamProductivity } from "@/lib/api/team-productivity";
import { fetchTasks, reassignTask } from "@/lib/api/tasks";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from "@/components/ui/select";

export default function TeamWorkloadPage() {
  const queryClient = useQueryClient();
  const [selectedAdvocate, setSelectedAdvocate] = useState<string>("all");

  const { data, isLoading } = useQuery({
    queryKey: ["team-productivity"],
    queryFn: fetchTeamProductivity,
  });

  const { data: openTasks } = useQuery({
    queryKey: ["team-open-tasks", selectedAdvocate],
    queryFn: () =>
      fetchTasks({
        per_page: 20,
        assigned_to: selectedAdvocate === "all" ? undefined : Number(selectedAdvocate),
      }),
  });

  const reassignMutation = useMutation({
    mutationFn: ({ taskId, assigned_to }: { taskId: number; assigned_to: number }) =>
      reassignTask(taskId, assigned_to),
    onSuccess: () => {
      toast.success("Task reassigned");
      queryClient.invalidateQueries({ queryKey: ["team-open-tasks"] });
      queryClient.invalidateQueries({ queryKey: ["team-productivity"] });
    },
    onError: (err: Error) => toast.error(err.message),
  });

  const rows = data?.rows ?? [];
  const tasks = openTasks?.data ?? [];

  return (
    <div className="space-y-6">
      <PageHeader
        title="Chamber team workload"
        description="Factual assignments and completion metrics — not competence rankings or surveillance scores."
        action={
          <Button asChild variant="outline" size="sm">
            <Link href="/team">Manage members</Link>
          </Button>
        }
      />

      {data?.note ? <p className="text-xs text-muted">{data.note}</p> : null}

      {isLoading ? (
        <LoadingSkeleton rows={5} />
      ) : rows.length === 0 ? (
        <EmptyState title="No workload data" description="Active chamber members will appear here." />
      ) : (
        <>
          <div className="overflow-x-auto rounded-lg border border-border bg-card">
            <table className="w-full min-w-[760px] text-left text-sm">
              <thead className="border-b border-border text-muted">
                <tr>
                  <th className="px-4 py-3">Advocate</th>
                  <th className="px-4 py-3">Matters</th>
                  <th className="px-4 py-3">Hearings</th>
                  <th className="px-4 py-3">Open tasks</th>
                  <th className="px-4 py-3">Overdue</th>
                  <th className="px-4 py-3">Prep pending</th>
                  <th className="px-4 py-3">Done (30d)</th>
                </tr>
              </thead>
              <tbody>
                {rows.map((row) => (
                  <tr key={row.advocate_id} className="border-b border-border/70">
                    <td className="px-4 py-3 font-medium text-heading">{row.name}</td>
                    <td className="px-4 py-3">
                      <Link
                        href={`/matters?advocate_id=${row.advocate_id}`}
                        className="text-antique-gold hover:underline"
                      >
                        {row.assigned_matters}
                      </Link>
                    </td>
                    <td className="px-4 py-3">
                      <Link
                        href={`/hearings?advocate_id=${row.advocate_id}`}
                        className="text-antique-gold hover:underline"
                      >
                        {row.upcoming_hearings}
                      </Link>
                    </td>
                    <td className="px-4 py-3">{row.open_tasks}</td>
                    <td className="px-4 py-3">{row.overdue_tasks}</td>
                    <td className="px-4 py-3">{row.prep_pending}</td>
                    <td className="px-4 py-3">{row.completed_tasks_30d}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>

          {/* Mobile cards */}
          <div className="grid gap-3 md:hidden">
            {rows.map((row) => (
              <Card key={`m-${row.advocate_id}`}>
                <CardContent className="space-y-2 p-4 text-sm">
                  <p className="font-medium text-heading">{row.name}</p>
                  <div className="grid grid-cols-2 gap-2 text-xs">
                    <span>Matters: {row.assigned_matters}</span>
                    <span>Hearings: {row.upcoming_hearings}</span>
                    <span>Open: {row.open_tasks}</span>
                    <span>Overdue: {row.overdue_tasks}</span>
                  </div>
                </CardContent>
              </Card>
            ))}
          </div>
        </>
      )}

      <Card>
        <CardHeader className="flex flex-row flex-wrap items-center justify-between gap-3">
          <CardTitle className="text-base">Reassign open tasks</CardTitle>
          <Select value={selectedAdvocate} onValueChange={setSelectedAdvocate}>
            <SelectTrigger className="w-[200px] bg-card">
              <SelectValue placeholder="Filter advocate" />
            </SelectTrigger>
            <SelectContent>
              <SelectItem value="all">All advocates</SelectItem>
              {rows.map((row) => (
                <SelectItem key={row.advocate_id} value={String(row.advocate_id)}>
                  {row.name}
                </SelectItem>
              ))}
            </SelectContent>
          </Select>
        </CardHeader>
        <CardContent className="space-y-3">
          {tasks.length === 0 ? (
            <p className="text-sm text-muted">No open tasks in this filter.</p>
          ) : (
            tasks.map((task) => (
              <div
                key={task.id}
                className="flex flex-col gap-2 border-b border-border py-3 sm:flex-row sm:items-center sm:justify-between"
              >
                <div className="min-w-0">
                  <Link href={`/tasks/${task.id}`} className="font-medium text-heading hover:text-antique-gold">
                    {task.title}
                  </Link>
                  <p className="text-xs text-muted">
                    Due {task.due_at || "—"} · Matter {task.matter_id ?? "—"}
                  </p>
                </div>
                <Select
                  onValueChange={(value) =>
                    reassignMutation.mutate({ taskId: task.id, assigned_to: Number(value) })
                  }
                >
                  <SelectTrigger className="w-full sm:w-[180px]">
                    <SelectValue placeholder="Reassign to…" />
                  </SelectTrigger>
                  <SelectContent>
                    {rows.map((row) => (
                      <SelectItem key={row.advocate_id} value={String(row.advocate_id)}>
                        {row.name}
                      </SelectItem>
                    ))}
                  </SelectContent>
                </Select>
              </div>
            ))
          )}
        </CardContent>
      </Card>
    </div>
  );
}
