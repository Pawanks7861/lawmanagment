"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import Link from "next/link";
import { useParams } from "next/navigation";
import { Download, RotateCcw } from "lucide-react";
import { toast } from "sonner";
import { PageHeader } from "@/components/layout/PageHeader";
import { LoadingSkeleton } from "@/components/shared/LoadingSkeleton";
import { EmptyState } from "@/components/shared/EmptyState";
import { StatusBadge } from "@/components/shared/StatusBadge";
import {
  downloadBlockedMessage,
  downloadDocumentFile,
  fetchDocument,
  fetchDocumentShares,
  isDocumentDownloadAllowed,
  rescanDocument,
} from "@/lib/api/documents";
import { ApiError } from "@/lib/api/client";
import { useSession } from "@/lib/auth/session";
import { formatFileSize } from "@/lib/utils";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Badge } from "@/components/ui/badge";

export default function DocumentDetailPage() {
  const params = useParams();
  const id = params.id as string;
  const queryClient = useQueryClient();
  const { data: session } = useSession();
  const canManageQuarantine = session?.permissions?.includes("documents.manage_quarantine") ?? false;

  const { data, isLoading, error } = useQuery({
    queryKey: ["document", id],
    queryFn: () => fetchDocument(id),
  });

  const { data: shares } = useQuery({
    queryKey: ["document", id, "shares"],
    queryFn: () => fetchDocumentShares(id),
    enabled: !!data,
  });

  const downloadMutation = useMutation({
    mutationFn: (opts?: { versionId?: number; filename?: string; scanStatus?: string }) =>
      downloadDocumentFile(
        id,
        opts?.filename ?? data?.document.original_filename ?? "document",
        opts?.versionId
      ),
    onError: (err: Error) => toast.error(err.message),
  });

  const rescanMutation = useMutation({
    mutationFn: () => rescanDocument(id),
    onSuccess: (doc) => {
      queryClient.setQueryData(["document", id], (prev: typeof data) =>
        prev ? { ...prev, document: { ...prev.document, scan_status: doc.scan_status } } : prev
      );
      toast.success("Rescan queued.");
    },
    onError: (err: Error) => toast.error(err.message),
  });

  if (isLoading) return <LoadingSkeleton rows={8} />;
  if (error instanceof ApiError && error.status === 404) {
    return (
      <EmptyState
        title="Document not found"
        action={
          <Button asChild variant="outline">
            <Link href="/documents">Back</Link>
          </Button>
        }
      />
    );
  }
  if (!data) return <EmptyState title="Unable to load document" />;

  const { document, versions } = data;
  const latestDownloadAllowed = isDocumentDownloadAllowed(document.scan_status, { canManageQuarantine });

  return (
    <div className="space-y-6">
      <PageHeader
        title={document.title}
        description={document.original_filename ?? undefined}
        action={
          <div className="flex flex-wrap gap-2">
            {canManageQuarantine && document.available_actions?.includes("rescan") ? (
              <Button
                size="sm"
                variant="outline"
                disabled={rescanMutation.isPending}
                onClick={() => rescanMutation.mutate()}
              >
                <RotateCcw className="h-4 w-4" />
                Rescan
              </Button>
            ) : null}
            <Button
              size="sm"
              disabled={downloadMutation.isPending || !latestDownloadAllowed}
              title={!latestDownloadAllowed ? downloadBlockedMessage(document.scan_status) : undefined}
              onClick={() =>
                downloadMutation.mutate({ filename: document.original_filename ?? "document" })
              }
            >
              <Download className="h-4 w-4" />
              Download latest
            </Button>
          </div>
        }
      />

      {!latestDownloadAllowed ? (
        <p className="text-sm text-amber-700">{downloadBlockedMessage(document.scan_status)}</p>
      ) : null}

      <div className="grid gap-4 lg:grid-cols-3">
        <Card className="lg:col-span-2">
          <CardHeader>
            <CardTitle className="text-base">Versions</CardTitle>
          </CardHeader>
          <CardContent>
            <ul className="divide-y divide-border">
              {versions.map((v) => {
                const versionAllowed = isDocumentDownloadAllowed(v.scan_status, { canManageQuarantine });
                return (
                  <li key={v.id} className="flex items-center justify-between py-3 text-sm">
                    <div>
                      <p className="font-medium text-heading">v{v.version_number}</p>
                      <p className="text-xs text-muted">
                        {v.original_filename ?? "—"} · {formatFileSize(v.file_size)}
                      </p>
                      <StatusBadge kind="scan" status={v.scan_status} className="mt-1" />
                    </div>
                    <Button
                      variant="ghost"
                      size="sm"
                      disabled={!versionAllowed}
                      title={!versionAllowed ? downloadBlockedMessage(v.scan_status) : undefined}
                      onClick={() =>
                        downloadMutation.mutate({
                          versionId: v.id,
                          filename: v.original_filename ?? `document-v${v.version_number}`,
                          scanStatus: v.scan_status,
                        })
                      }
                    >
                      <Download className="h-4 w-4" />
                    </Button>
                  </li>
                );
              })}
            </ul>
          </CardContent>
        </Card>

        <Card>
          <CardHeader>
            <CardTitle className="text-base">Metadata</CardTitle>
          </CardHeader>
          <CardContent className="space-y-3 text-sm">
            <MetaRow label="Category" value={document.category?.toString().replace(/_/g, " ") ?? "—"} />
            <MetaRow label="MIME" value={document.mime_type ?? "—"} />
            <p className="text-xs text-muted">Malware scan</p>
            <StatusBadge kind="scan" status={document.scan_status} />
            <MetaRow label="Uploaded by" value={document.uploaded_by?.name ?? "—"} />
            <MetaRow label="Created" value={document.created_at ?? "—"} />
          </CardContent>
        </Card>
      </div>

      <Card>
        <CardHeader>
          <CardTitle className="text-base">Client shares</CardTitle>
        </CardHeader>
        <CardContent>
          {shares?.length ? (
            <ul className="space-y-2 text-sm">
              {shares.map((share) => (
                <li key={share.id} className="flex items-center justify-between rounded-md border border-border px-3 py-2">
                  <span>{share.sharedWith?.name ?? share.shared_with?.name ?? `User #${share.shared_with_user_id}`}</span>
                  {share.expires_at ? (
                    <Badge variant="secondary">Expires {share.expires_at}</Badge>
                  ) : (
                    <Badge variant="secondary">Active</Badge>
                  )}
                </li>
              ))}
            </ul>
          ) : (
            <p className="text-sm text-muted">No portal shares yet.</p>
          )}
        </CardContent>
      </Card>

      {document.description ? (
        <Card>
          <CardHeader>
            <CardTitle className="text-base">Description</CardTitle>
          </CardHeader>
          <CardContent className="text-sm whitespace-pre-wrap text-body">{document.description}</CardContent>
        </Card>
      ) : null}
    </div>
  );
}

function MetaRow({ label, value }: { label: string; value: string }) {
  return (
    <div>
      <p className="text-xs text-muted">{label}</p>
      <p className="capitalize text-heading">{value}</p>
    </div>
  );
}