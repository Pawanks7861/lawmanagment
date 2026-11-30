"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import Link from "next/link";
import { useParams } from "next/navigation";
import { useEffect, useState } from "react";
import { format, parseISO, isValid } from "date-fns";
import { toast } from "sonner";
import { PageHeader } from "@/components/layout/PageHeader";
import { StatusBadge } from "@/components/shared/StatusBadge";
import { LoadingSkeleton } from "@/components/shared/LoadingSkeleton";
import { EmptyState } from "@/components/shared/EmptyState";
import { fetchTask, updateTask } from "@/lib/api/tasks";
import { toastTransitionError } from "@/lib/api/transition-errors";
import type { TaskStatus } from "@/types/api";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Textarea } from "@/components/ui/textarea";
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from "@/components/ui/select";

export default function TaskDetailPage() {
  const params = useParams();
  const id = params.id as string;
  const queryClient = useQueryClient();

  const { data: task, isLoading } = useQuery({
    queryKey: ["task", id],
    queryFn: () => fetchTask(id),
  });

  const [title, setTitle] = useState("");
  const [description, setDescription] = useState("");
  const [status, setStatus] = useState<TaskStatus>("pending");
  const [dueAt, setDueAt] = useState("");

  useEffect(() => {
    if (!task) return;
    setTitle(task.title);
    setDescription(task.description ?? "");
    setStatus(task.status ?? "pending");
    if (task.due_at) {
      try {
        const d = parseISO(task.due_at);
        if (isValid(d)) setDueAt(format(d, "yyyy-MM-dd"));
      } catch {
        setDueAt("");
      }
    }
  }, [task]);

  const mutation = useMutation({
    mutationFn: () =>
      updateTask(id, {
        title,
        description: description || null,
        status,
        due_at: dueAt || null,
      }),
    onSuccess: () => {
      toast.success("Task updated");
      queryClient.invalidateQueries({ queryKey: ["task", id] });
    },
    onError: (error) => {
      toast.error(toastTransitionError(error));
    },
  });

  const statusOptions = [
    { value: "pending", label: "To Do" },
    { value: "in_progress", label: "In progress" },
    { value: "blocked", label: "Blocked" },
    { value: "completed", label: "Done" },
    { value: "cancelled", label: "Cancelled" },
  ];
  const allowedStatuses = new Set<string>([
    task?.status ?? status,
    ...(task?.available_actions ?? statusOptions.map((o) => o.value)),
  ]);
  const selectableStatuses = statusOptions.filter(
    (o) => allowedStatuses.has(o.value) || o.value === status
  );

  if (isLoading) return <LoadingSkeleton rows={6} />;
  if (!task) {
    return (
      <EmptyState
        title="Task not found"
        description="This task may not exist or the API returned 404."
        action={
          <Button asChild variant="outline">
            <Link href="/tasks">Back to tasks</Link>
          </Button>
        }
      />
    );
  }

  return (
    <div className="max-w-2xl space-y-6">
      <PageHeader
        title={task.title}
        description="Update status, due date, and notes."
        action={
          <Button variant="outline" asChild>
            <Link href="/tasks">All tasks</Link>
          </Button>
        }
      />

      <StatusBadge status={task.status} />

      <form
        onSubmit={(e) => {
          e.preventDefault();
          mutation.mutate();
        }}
        className="space-y-4 rounded-lg border border-border bg-card p-6"
      >
        <div className="space-y-2">
          <Label>Title</Label>
          <Input value={title} onChange={(e) => setTitle(e.target.value)} />
        </div>
        <div className="space-y-2">
          <Label>Description</Label>
          <Textarea
            value={description}
            onChange={(e) => setDescription(e.target.value)}
            rows={5}
          />
        </div>
        <div className="grid gap-4 sm:grid-cols-2">
          <div className="space-y-2">
            <Label>Status</Label>
            <Select value={status} onValueChange={(v) => setStatus(v as TaskStatus)}>
              <SelectTrigger>
                <SelectValue />
              </SelectTrigger>
              <SelectContent>
                {selectableStatuses.map((o) => (
                  <SelectItem key={o.value} value={o.value}>
                    {o.label}
                  </SelectItem>
                ))}
              </SelectContent>
            </Select>
          </div>
          <div className="space-y-2">
            <Label>Due date</Label>
            <Input
              type="date"
              value={dueAt}
              onChange={(e) => setDueAt(e.target.value)}
            />
          </div>
        </div>
        {task.matter_id ? (
          <p className="text-sm text-muted">
            Matter:{" "}
            <Link
              href={`/matters/${task.matter_id}`}
              className="text-heading hover:text-antique-gold"
            >
              {task.matter?.title ?? `#${task.matter_id}`}
            </Link>
          </p>
        ) : null}
        <Button type="submit" disabled={mutation.isPending}>
          {mutation.isPending ? "Saving…" : "Save changes"}
        </Button>
      </form>
    </div>
  );
}