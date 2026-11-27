"use client";

import Link from "next/link";
import { useState } from "react";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { format, parseISO, isValid } from "date-fns";
import { toast } from "sonner";
import { fetchHearings } from "@/lib/api/hearings";
import { fetchTasks } from "@/lib/api/tasks";
import {
  createMatterNote,
  deleteMatterNote,
  fetchMatterNotes,
} from "@/lib/api/matter-notes";
import { EmptyState } from "@/components/shared/EmptyState";
import { LoadingSkeleton } from "@/components/shared/LoadingSkeleton";
import { StatusBadge } from "@/components/shared/StatusBadge";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Textarea } from "@/components/ui/textarea";

function fmtDate(value?: string | null) {
  if (!value) return "—";
  try {
    const d = parseISO(value);
    return isValid(d) ? format(d, "dd MMM yyyy") : value;
  } catch {
    return value;
  }
}

export function MatterHearingsTab({ matterId }: { matterId: number }) {
  const { data, isLoading } = useQuery({
    queryKey: ["hearings", "matter", matterId],
    queryFn: () => fetchHearings({ matter_id: matterId, per_page: 50, page: 1 }),
  });

  if (isLoading) return <LoadingSkeleton rows={4} />;

  const rows = data?.data ?? [];

  return (
    <Card>
      <CardHeader className="flex flex-row items-center justify-between">
        <CardTitle className="text-base">Hearings</CardTitle>
        <div className="flex gap-2">
          <Button asChild size="sm" variant="outline">
            <Link href={`/hearings/new?matter_id=${matterId}`}>Schedule</Link>
          </Button>
          <Button asChild size="sm" variant="ghost">
            <Link href={`/hearings?matter_id=${matterId}`}>View all</Link>
          </Button>
        </div>
      </CardHeader>
      <CardContent>
        {rows.length ? (
          <ul className="divide-y divide-border">
            {rows.map((h) => (
              <li key={h.id} className="flex items-center justify-between py-3 text-sm">
                <div>
                  <Link
                    href={`/hearings/${h.id}`}
                    className="font-medium text-heading hover:text-antique-gold"
                  >
                    {h.title}
                  </Link>
                  <p className="text-muted">
                    {fmtDate(h.scheduled_at)}
                    {h.scheduled_time ? ` · ${h.scheduled_time}` : ""}
                  </p>
                </div>
                <StatusBadge status={h.status} />
              </li>
            ))}
          </ul>
        ) : (
          <EmptyState
            title="No hearings"
            description="Schedule court dates linked to this matter."
            action={
              <Button asChild size="sm">
                <Link href={`/hearings/new?matter_id=${matterId}`}>Schedule hearing</Link>
              </Button>
            }
          />
        )}
      </CardContent>
    </Card>
  );
}

export function MatterTasksTab({ matterId }: { matterId: number }) {
  const { data, isLoading } = useQuery({
    queryKey: ["tasks", "matter", matterId],
    queryFn: () => fetchTasks({ matter_id: matterId, per_page: 50, page: 1 }),
  });

  if (isLoading) return <LoadingSkeleton rows={4} />;

  const rows = data?.data ?? [];

  return (
    <Card>
      <CardHeader className="flex flex-row items-center justify-between">
        <CardTitle className="text-base">Tasks</CardTitle>
        <div className="flex gap-2">
          <Button asChild size="sm" variant="outline">
            <Link href={`/tasks/new?matter_id=${matterId}`}>New task</Link>
          </Button>
          <Button asChild size="sm" variant="ghost">
            <Link href={`/tasks?matter_id=${matterId}`}>View all</Link>
          </Button>
        </div>
      </CardHeader>
      <CardContent>
        {rows.length ? (
          <ul className="divide-y divide-border">
            {rows.map((t) => (
              <li key={t.id} className="flex items-center justify-between py-3 text-sm">
                <div>
                  <Link
                    href={`/tasks/${t.id}`}
                    className="font-medium text-heading hover:text-antique-gold"
                  >
                    {t.title}
                  </Link>
                  {t.due_at ? <p className="text-muted">Due {fmtDate(t.due_at)}</p> : null}
                </div>
                <StatusBadge status={t.status} />
              </li>
            ))}
          </ul>
        ) : (
          <EmptyState
            title="No tasks"
            description="Track preparation and follow-ups for this matter."
            action={
              <Button asChild size="sm">
                <Link href={`/tasks/new?matter_id=${matterId}`}>Create task</Link>
              </Button>
            }
          />
        )}
      </CardContent>
    </Card>
  );
}

export function MatterFeesTab({ matterId }: { matterId: number }) {
  return (
    <Card>
      <CardHeader>
        <CardTitle className="text-base">Fee ledger</CardTitle>
      </CardHeader>
      <CardContent className="space-y-3 text-sm text-muted">
        <p>Agreements, invoices, and payments for this matter live in the fee module.</p>
        <Button asChild size="sm" variant="outline">
          <Link href={`/fees?matter=${matterId}`}>Open fee ledger</Link>
        </Button>
      </CardContent>
    </Card>
  );
}

export function MatterNotesTab({ matterId }: { matterId: number }) {
  const queryClient = useQueryClient();
  const [body, setBody] = useState("");

  const { data: notes, isLoading } = useQuery({
    queryKey: ["matter-notes", matterId],
    queryFn: () => fetchMatterNotes(matterId),
  });

  const addNote = useMutation({
    mutationFn: () => createMatterNote(matterId, body.trim()),
    onSuccess: () => {
      toast.success("Note added");
      setBody("");
      queryClient.invalidateQueries({ queryKey: ["matter-notes", matterId] });
    },
    onError: (err: Error) => toast.error(err.message),
  });

  const removeNote = useMutation({
    mutationFn: (noteId: number) => deleteMatterNote(matterId, noteId),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["matter-notes", matterId] });
    },
    onError: (err: Error) => toast.error(err.message),
  });

  if (isLoading) return <LoadingSkeleton rows={4} />;

  return (
    <Card>
      <CardHeader>
        <CardTitle className="text-base">Internal notes</CardTitle>
      </CardHeader>
      <CardContent className="space-y-4">
        <div className="space-y-2">
          <Textarea
            value={body}
            onChange={(e) => setBody(e.target.value)}
            rows={3}
            placeholder="Chamber-only note…"
          />
          <Button
            type="button"
            size="sm"
            disabled={!body.trim() || addNote.isPending}
            onClick={() => addNote.mutate()}
          >
            Add note
          </Button>
        </div>
        {notes?.length ? (
          <ul className="divide-y divide-border">
            {notes.map((note) => (
              <li key={note.id} className="py-3 text-sm">
                <p className="text-body whitespace-pre-wrap">{note.body}</p>
                <div className="mt-2 flex items-center justify-between text-xs text-muted">
                  <span>
                    {note.user?.name ?? "Team"} · {fmtDate(note.created_at)}
                  </span>
                  <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    className="h-7 text-xs"
                    disabled={removeNote.isPending}
                    onClick={() => removeNote.mutate(note.id)}
                  >
                    Delete
                  </Button>
                </div>
              </li>
            ))}
          </ul>
        ) : (
          <EmptyState title="No notes" description="Notes are visible only inside the chamber." />
        )}
      </CardContent>
    </Card>
  );
}