"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import Link from "next/link";
import { useParams } from "next/navigation";
import { useEffect, useState } from "react";
import { toast } from "sonner";
import { PageHeader } from "@/components/layout/PageHeader";
import { EmptyState } from "@/components/shared/EmptyState";
import { LoadingSkeleton } from "@/components/shared/LoadingSkeleton";
import { StatusBadge } from "@/components/shared/StatusBadge";
import { fetchGeneratedDocument, updateGeneratedDocument } from "@/lib/api/documents";
import { pdfExports } from "@/lib/api/exports";
import { toastTransitionError } from "@/lib/api/transition-errors";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Textarea } from "@/components/ui/textarea";

export default function GeneratedDraftDetailPage() {
  const params = useParams();
  const id = params.id as string;
  const queryClient = useQueryClient();
  const [title, setTitle] = useState("");
  const [body, setBody] = useState("");
  const [previewOpen, setPreviewOpen] = useState(false);

  const { data: draft, isLoading } = useQuery({
    queryKey: ["generated-document", id],
    queryFn: () => fetchGeneratedDocument(id),
  });

  useEffect(() => {
    if (draft) {
      setTitle(draft.title);
      setBody(draft.body ?? "");
    }
  }, [draft]);

  const saveMutation = useMutation({
    mutationFn: () => updateGeneratedDocument(id, { title, body }),
    onSuccess: (saved) => {
      toast.success("Draft saved");
      queryClient.setQueryData(["generated-document", id], saved);
      queryClient.invalidateQueries({ queryKey: ["generated-documents"] });
    },
    onError: (err: Error) => toast.error(toastTransitionError(err)),
  });

  const statusMutation = useMutation({
    mutationFn: (status: string) => updateGeneratedDocument(id, { status }),
    onSuccess: (saved) => {
      toast.success(`Status updated to ${saved.status.replaceAll("_", " ")}`);
      queryClient.setQueryData(["generated-document", id], saved);
      queryClient.invalidateQueries({ queryKey: ["generated-documents"] });
    },
    onError: (err: Error) => toast.error(toastTransitionError(err)),
  });

  if (isLoading) return <LoadingSkeleton rows={8} />;
  if (!draft) return <EmptyState title="Draft not found" />;

  const isDraft = draft.status === "draft";
  const actions = draft.available_actions ?? [];

  return (
    <div className="space-y-6">
      <PageHeader
        title={draft.title}
        description={[
          draft.template?.name,
          draft.matter
            ? `${draft.matter.matter_number}${draft.matter.client ? ` · ${draft.matter.client.name}` : ""}`
            : null,
          draft.generator?.name ? `Created by ${draft.generator.name}` : null,
          draft.created_at ? new Date(draft.created_at).toLocaleString("en-IN") : null,
        ]
          .filter(Boolean)
          .join(" · ")}
        action={
          <div className="flex flex-wrap items-center gap-2">
            <StatusBadge status={draft.status} />
            {isDraft ? (
              <Button
                size="sm"
                className="bg-antique-gold text-white hover:bg-hover-gold"
                disabled={saveMutation.isPending}
                onClick={() => saveMutation.mutate()}
              >
                {saveMutation.isPending ? "Saving…" : "Save draft"}
              </Button>
            ) : null}
            <Button size="sm" variant="outline" onClick={() => setPreviewOpen((v) => !v)}>
              {previewOpen ? "Hide preview" : "Preview"}
            </Button>
            <Button
              size="sm"
              variant="outline"
              onClick={() =>
                pdfExports
                  .generatedDocument(draft.id, draft.title)
                  .catch((err: Error) => toast.error(err.message))
              }
            >
              Download PDF
            </Button>
            {actions.includes("pending_review") ? (
              <Button
                size="sm"
                variant="outline"
                disabled={statusMutation.isPending}
                onClick={() => statusMutation.mutate("pending_review")}
              >
                Submit for review
              </Button>
            ) : null}
            {actions.includes("approved") ? (
              <Button
                size="sm"
                variant="outline"
                disabled={statusMutation.isPending}
                onClick={() => statusMutation.mutate("approved")}
              >
                Approve
              </Button>
            ) : null}
            {actions.includes("archived") ? (
              <Button
                size="sm"
                variant="outline"
                disabled={statusMutation.isPending}
                onClick={() => statusMutation.mutate("archived")}
              >
                Archive
              </Button>
            ) : null}
            <Button asChild size="sm" variant="outline">
              <Link href="/documents/generated">All drafts</Link>
            </Button>
          </div>
        }
      />

      <p className="rounded-md bg-warm-secondary/80 px-3 py-2 text-xs text-muted">
        {draft.template_disclaimer}
      </p>

      {previewOpen ? (
        <Card>
          <CardHeader>
            <CardTitle className="text-base">Print preview</CardTitle>
          </CardHeader>
          <CardContent>
            <article className="mx-auto max-w-3xl whitespace-pre-wrap rounded-md border border-border bg-card p-8 text-sm leading-relaxed text-heading shadow-sm">
              {body || draft.body}
            </article>
          </CardContent>
        </Card>
      ) : null}

      <Card>
        <CardHeader>
          <CardTitle className="text-base">
            {isDraft ? "Editable draft body" : "Document body"}
          </CardTitle>
        </CardHeader>
        <CardContent className="space-y-4">
          <div className="space-y-2">
            <Label htmlFor="draft-title">Title</Label>
            <Input
              id="draft-title"
              value={title}
              onChange={(e) => setTitle(e.target.value)}
              disabled={!isDraft}
            />
          </div>
          <div className="space-y-2">
            <Label htmlFor="draft-body">Content</Label>
            <Textarea
              id="draft-body"
              value={body}
              onChange={(e) => setBody(e.target.value)}
              disabled={!isDraft}
              rows={22}
              className="font-mono text-sm leading-relaxed"
            />
          </div>
          {!isDraft ? (
            <p className="text-xs text-muted">
              This document is no longer in draft status, so line-item editing is locked.
            </p>
          ) : null}
        </CardContent>
      </Card>
    </div>
  );
}
