"use client";

import { useState } from "react";
import { toast } from "sonner";
import { FormDrawer } from "@/components/shared/FormDrawer";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Textarea } from "@/components/ui/textarea";
import { createHearing } from "@/lib/api/hearings";
import { createTask } from "@/lib/api/tasks";
import { apiClient, ApiError } from "@/lib/api/client";

type DrawerKind = "hearing" | "task" | "note" | null;

interface MatterQuickDrawersProps {
  matterId: number;
}

export function MatterQuickDrawers({ matterId }: MatterQuickDrawersProps) {
  const [kind, setKind] = useState<DrawerKind>(null);
  const [submitting, setSubmitting] = useState(false);
  const [title, setTitle] = useState("");
  const [body, setBody] = useState("");
  const [scheduledAt, setScheduledAt] = useState("");
  const [scheduledTime, setScheduledTime] = useState("");

  const reset = () => {
    setKind(null);
    setTitle("");
    setBody("");
    setScheduledAt("");
    setScheduledTime("");
  };

  const submit = async () => {
    if (!kind) return;
    setSubmitting(true);

    try {
      if (kind === "hearing") {
        if (!scheduledAt) {
          toast.error("Scheduled date is required");
          setSubmitting(false);
          return;
        }
        await createHearing({
          matter_id: matterId,
          title: title || "Hearing",
          scheduled_at: scheduledAt,
          scheduled_time: scheduledTime || null,
          notes: body || null,
          status: "scheduled",
        });
        toast.success("Hearing added");
      } else if (kind === "task") {
        if (!title.trim()) {
          toast.error("Task title is required");
          setSubmitting(false);
          return;
        }
        await createTask({
          matter_id: matterId,
          title,
          description: body || null,
          status: "pending",
        });
        toast.success("Task added");
      } else {
        await apiClient(`/api/v1/matters/${matterId}/notes`, {
          method: "POST",
          body: JSON.stringify({ body: body || title }),
        });
        toast.success("Note added");
      }
      reset();
    } catch (error) {
      if (error instanceof ApiError && (error.status === 404 || error.status === 405)) {
        toast.info("This action will be available when the API endpoint is ready.");
      } else if (error instanceof ApiError) {
        toast.error(error.message);
      } else {
        toast.error("Could not save");
      }
    } finally {
      setSubmitting(false);
    }
  };

  const titles: Record<Exclude<DrawerKind, null>, string> = {
    hearing: "Add hearing",
    task: "Add task",
    note: "Add note",
  };

  return (
    <>
      <div className="flex flex-wrap gap-2">
        <Button type="button" variant="outline" size="sm" onClick={() => setKind("hearing")}>
          Add Hearing
        </Button>
        <Button type="button" variant="outline" size="sm" onClick={() => setKind("task")}>
          Add Task
        </Button>
        <Button type="button" variant="outline" size="sm" onClick={() => setKind("note")}>
          Add Note
        </Button>
      </div>

      <FormDrawer
        open={kind !== null}
        onOpenChange={(open) => !open && reset()}
        title={kind ? titles[kind] : ""}
        footer={
          <div className="flex justify-end gap-2">
            <Button type="button" variant="outline" onClick={reset}>
              Cancel
            </Button>
            <Button type="button" onClick={submit} disabled={submitting}>
              {submitting ? "Saving…" : "Save"}
            </Button>
          </div>
        }
      >
        {kind === "hearing" ? (
          <div className="space-y-4">
            <div className="space-y-2">
              <Label>Title</Label>
              <Input value={title} onChange={(e) => setTitle(e.target.value)} />
            </div>
            <div className="space-y-2">
              <Label>Date</Label>
              <Input
                type="date"
                value={scheduledAt}
                onChange={(e) => setScheduledAt(e.target.value)}
              />
            </div>
            <div className="space-y-2">
              <Label>Time (optional)</Label>
              <Input
                type="time"
                value={scheduledTime}
                onChange={(e) => setScheduledTime(e.target.value)}
              />
            </div>
            <div className="space-y-2">
              <Label>Notes</Label>
              <Textarea value={body} onChange={(e) => setBody(e.target.value)} rows={3} />
            </div>
          </div>
        ) : null}
        {kind === "task" ? (
          <div className="space-y-4">
            <div className="space-y-2">
              <Label>Title</Label>
              <Input value={title} onChange={(e) => setTitle(e.target.value)} />
            </div>
            <div className="space-y-2">
              <Label>Description</Label>
              <Textarea value={body} onChange={(e) => setBody(e.target.value)} rows={4} />
            </div>
          </div>
        ) : null}
        {kind === "note" ? (
          <div className="space-y-2">
            <Label>Note</Label>
            <Textarea value={body} onChange={(e) => setBody(e.target.value)} rows={6} />
          </div>
        ) : null}
      </FormDrawer>
    </>
  );
}