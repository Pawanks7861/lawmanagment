"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import Link from "next/link";
import { useState } from "react";
import { toast } from "sonner";
import {
  addPrepItem,
  confirmHearingReady,
  fetchHearingPreparation,
  instantiatePreparation,
  reopenHearingPreparation,
  updateHearingBrief,
  updatePrepItem,
} from "@/lib/api/hearing-prep";
import { aiHearingBrief } from "@/lib/api/ai";
import { ApiError } from "@/lib/api/client";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Textarea } from "@/components/ui/textarea";
import { Tabs, TabsContent, TabsList, TabsTrigger } from "@/components/ui/tabs";
import { EmptyState } from "@/components/shared/EmptyState";
import { LoadingSkeleton } from "@/components/shared/LoadingSkeleton";
import { StatusBadge } from "@/components/shared/StatusBadge";

export function HearingPreparationPanel({ hearingId }: { hearingId: string }) {
  const queryClient = useQueryClient();
  const [brief, setBrief] = useState("");
  const [newItem, setNewItem] = useState("");

  const { data, isLoading } = useQuery({
    queryKey: ["hearing-prep", hearingId],
    queryFn: async () => {
      const res = await fetchHearingPreparation(hearingId);
      setBrief(res.data.hearing.case_brief ?? "");
      return res.data;
    },
  });

  const refresh = () => {
    queryClient.invalidateQueries({ queryKey: ["hearing-prep", hearingId] });
    queryClient.invalidateQueries({ queryKey: ["hearing", hearingId] });
  };

  const instantiate = useMutation({
    mutationFn: () => instantiatePreparation(hearingId),
    onSuccess: () => {
      toast.success("Checklist created from template");
      refresh();
    },
    onError: (e: Error) => toast.error(e instanceof ApiError ? e.message : e.message),
  });

  const completeItem = useMutation({
    mutationFn: (itemId: number) => updatePrepItem(hearingId, itemId, { status: "completed" }),
    onSuccess: () => {
      toast.success("Checklist item completed");
      refresh();
    },
    onError: (e: Error) => toast.error(e.message),
  });

  const confirmReady = useMutation({
    mutationFn: () => confirmHearingReady(hearingId),
    onSuccess: () => {
      toast.success("Hearing marked Ready (advocate confirmed)");
      refresh();
    },
    onError: (e: Error) => toast.error(e instanceof ApiError ? e.message : e.message),
  });

  if (isLoading) return <LoadingSkeleton rows={6} />;
  if (!data) return <EmptyState title="Preparation unavailable" description="Could not load workspace." />;

  const progress = data.progress;
  const hearing = data.hearing;

  return (
    <div className="space-y-4">
      <Card className="border-border bg-warm-secondary/20">
        <CardContent className="flex flex-wrap items-center justify-between gap-3 p-4">
          <div>
            <p className="text-sm font-medium text-heading">
              Preparation: {progress.required_completed} of {progress.required_total} required items
              completed ({progress.percent}%)
            </p>
            <p className="text-xs text-muted">{progress.note}</p>
            <div className="mt-2 flex gap-2">
              <StatusBadge status={hearing.preparation_status ?? "not_started"} />
              {hearing.court_date_verified ? (
                <span className="text-xs text-muted">Court date verified</span>
              ) : (
                <span className="text-xs text-amber-800">Court date unverified</span>
              )}
            </div>
          </div>
          <div className="flex flex-wrap gap-2">
            {(data.preparation_items ?? []).length === 0 ? (
              <Button
                size="sm"
                className="bg-antique-gold text-white hover:bg-hover-gold"
                disabled={instantiate.isPending}
                onClick={() => instantiate.mutate()}
              >
                Load checklist
              </Button>
            ) : null}
            <Button
              size="sm"
              disabled={!progress.can_confirm_ready || confirmReady.isPending}
              onClick={() => confirmReady.mutate()}
            >
              Confirm Ready
            </Button>
            <Button
              size="sm"
              variant="outline"
              onClick={() =>
                reopenHearingPreparation(hearingId)
                  .then(() => {
                    toast.success("Preparation reopened");
                    refresh();
                  })
                  .catch((e: Error) => toast.error(e.message))
              }
            >
              Reopen
            </Button>
            <Button
              size="sm"
              variant="outline"
              onClick={() =>
                aiHearingBrief(hearingId)
                  .then((row) => {
                    toast.message("AI case brief draft ready — review before use");
                    if (row.output_text) {
                      setBrief((prev) => (prev ? `${prev}\n\n${row.output_text}` : row.output_text || ""));
                    }
                  })
                  .catch((e: Error) => toast.error(e instanceof ApiError ? e.message : e.message))
              }
            >
              AI draft brief
            </Button>
          </div>
        </CardContent>
      </Card>

      <Tabs defaultValue="checklist">
        <TabsList className="flex h-auto flex-wrap">
          <TabsTrigger value="brief">Case Brief</TabsTrigger>
          <TabsTrigger value="checklist">Checklist</TabsTrigger>
          <TabsTrigger value="orders">Orders</TabsTrigger>
          <TabsTrigger value="documents">Documents</TabsTrigger>
          <TabsTrigger value="tasks">Tasks</TabsTrigger>
          <TabsTrigger value="notes">Notes</TabsTrigger>
          <TabsTrigger value="team">Team</TabsTrigger>
        </TabsList>

        <TabsContent value="brief" className="mt-4 space-y-3">
          <Card>
            <CardHeader>
              <CardTitle className="text-base">Manual case brief</CardTitle>
            </CardHeader>
            <CardContent className="space-y-3 text-sm">
              <p className="text-xs text-muted">
                Advocate-authored brief only — not an AI or court-certified summary.
              </p>
              <ul className="space-y-1 text-muted">
                <li>Matter: {hearing.matter?.title ?? "—"}</li>
                <li>Client: {hearing.matter?.client?.name ?? "—"}</li>
                <li>
                  Case:{" "}
                  {hearing.court_case_id ? (
                    <Link
                      className="text-antique-gold hover:underline"
                      href={`/matters/${hearing.matter_id}/cases/${hearing.court_case_id}`}
                    >
                      {hearing.court_case?.case_number}
                    </Link>
                  ) : (
                    "—"
                  )}
                </li>
                <li>CNR: {hearing.court_case?.cnr_number ?? "—"}</li>
                <li>Previous hearing: {(data.previous_hearing as { scheduled_at?: string } | null)?.scheduled_at ?? "—"}</li>
              </ul>
              <Textarea rows={6} value={brief} onChange={(e) => setBrief(e.target.value)} />
              <Button
                size="sm"
                onClick={() =>
                  updateHearingBrief(hearingId, brief)
                    .then(() => {
                      toast.success("Brief saved");
                      refresh();
                    })
                    .catch((e: Error) => toast.error(e.message))
                }
              >
                Save brief
              </Button>
            </CardContent>
          </Card>
        </TabsContent>

        <TabsContent value="checklist" className="mt-4 space-y-3">
          <Card>
            <CardHeader>
              <CardTitle className="text-base">Preparation checklist</CardTitle>
            </CardHeader>
            <CardContent className="space-y-3">
              {(data.preparation_items ?? []).length ? (
                <ul className="divide-y divide-border text-sm">
                  {data.preparation_items.map((item) => (
                    <li key={item.id} className="flex flex-wrap items-center justify-between gap-2 py-3">
                      <div>
                        <p className="font-medium text-heading">
                          {item.title}
                          {item.is_required ? (
                            <span className="ml-2 text-[10px] uppercase text-muted">Required</span>
                          ) : null}
                        </p>
                        <p className="text-xs text-muted">{item.description}</p>
                      </div>
                      <div className="flex items-center gap-2">
                        <StatusBadge status={item.status} />
                        {item.status !== "completed" ? (
                          <Button size="sm" variant="outline" onClick={() => completeItem.mutate(item.id)}>
                            Complete
                          </Button>
                        ) : null}
                      </div>
                    </li>
                  ))}
                </ul>
              ) : (
                <EmptyState
                  title="No checklist yet"
                  description="Load the chamber template or add items manually."
                />
              )}
              <div className="flex flex-wrap gap-2">
                <Input
                  placeholder="Add checklist item"
                  value={newItem}
                  onChange={(e) => setNewItem(e.target.value)}
                />
                <Button
                  size="sm"
                  disabled={!newItem.trim()}
                  onClick={() =>
                    addPrepItem(hearingId, { title: newItem, create_task: true })
                      .then(() => {
                        setNewItem("");
                        toast.success("Item added (task created)");
                        refresh();
                      })
                      .catch((e: Error) => toast.error(e.message))
                  }
                >
                  Add + task
                </Button>
              </div>
            </CardContent>
          </Card>
        </TabsContent>

        <TabsContent value="orders" className="mt-4">
          <Card>
            <CardContent className="space-y-2 p-4 text-sm">
              <p className="text-xs text-muted">{data.meta?.orders_note}</p>
              {(data.orders as Array<Record<string, unknown>>).length ? (
                (data.orders as Array<Record<string, unknown>>).map((o) => (
                  <div key={String(o.id)} className="border-b border-border py-2">
                    <p className="font-medium">{String(o.summary ?? o.title ?? `Order #${o.id}`)}</p>
                    <p className="text-xs text-muted">{String(o.order_date ?? "")}</p>
                  </div>
                ))
              ) : (
                <p className="text-muted">No court orders linked yet.</p>
              )}
              {(data.court_updates_pending as unknown[]).length ? (
                <p className="text-xs text-amber-800">
                  {(data.court_updates_pending as unknown[]).length} provider order/update proposal(s)
                  pending review on the court case.
                </p>
              ) : null}
            </CardContent>
          </Card>
        </TabsContent>

        <TabsContent value="documents" className="mt-4">
          <Card>
            <CardContent className="space-y-2 p-4 text-sm">
              {(data.linked_documents as Array<Record<string, unknown>>).length ? (
                (data.linked_documents as Array<{ id: number; document?: { id: number; title?: string; scan_status?: string } }>).map(
                  (row) => (
                    <div key={row.id} className="flex justify-between border-b border-border py-2">
                      <Link
                        href={`/documents/${row.document?.id}`}
                        className="font-medium hover:text-antique-gold"
                      >
                        {row.document?.title ?? `Document`}
                      </Link>
                      <StatusBadge kind="scan" status={row.document?.scan_status ?? "pending"} />
                    </div>
                  )
                )
              ) : (
                <p className="text-muted">No documents linked to this preparation.</p>
              )}
              {hearing.matter_id ? (
                <Button asChild size="sm" variant="outline">
                  <Link href={`/documents?matter_id=${hearing.matter_id}`}>Open matter documents</Link>
                </Button>
              ) : null}
            </CardContent>
          </Card>
        </TabsContent>

        <TabsContent value="tasks" className="mt-4">
          <Card>
            <CardContent className="space-y-2 p-4 text-sm">
              {(data.tasks as Array<Record<string, unknown>>).length ? (
                (data.tasks as Array<{ id: number; title?: string; status?: string }>).map((t) => (
                  <div key={t.id} className="flex justify-between border-b border-border py-2">
                    <Link href={`/tasks/${t.id}`} className="hover:text-antique-gold">
                      {t.title}
                    </Link>
                    <StatusBadge status={t.status ?? "pending"} />
                  </div>
                ))
              ) : (
                <p className="text-muted">No hearing-linked tasks yet.</p>
              )}
              <Button asChild size="sm" variant="outline">
                <Link href={`/tasks/new?matter_id=${hearing.matter_id ?? ""}&hearing_id=${hearingId}`}>
                  Create task
                </Link>
              </Button>
            </CardContent>
          </Card>
        </TabsContent>

        <TabsContent value="notes" className="mt-4">
          <Card>
            <CardContent className="space-y-2 p-4 text-sm">
              <Label>Internal preparation notes</Label>
              <p className="text-xs text-muted">Never auto-published to the client portal.</p>
              <p className="whitespace-pre-wrap text-heading">{hearing.notes || "No notes recorded."}</p>
            </CardContent>
          </Card>
        </TabsContent>

        <TabsContent value="team" className="mt-4">
          <Card>
            <CardContent className="space-y-2 p-4 text-sm">
              <p>Lead: {hearing.assigned_advocate?.name ?? "—"}</p>
              <p>Supporting: {(hearing as { supporting_advocate?: { name?: string } }).supporting_advocate?.name ?? "—"}</p>
            </CardContent>
          </Card>
        </TabsContent>
      </Tabs>
    </div>
  );
}
