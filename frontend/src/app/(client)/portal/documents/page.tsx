"use client";

import { useMutation, useQuery } from "@tanstack/react-query";
import { Download } from "lucide-react";
import { toast } from "sonner";
import { PageHeader } from "@/components/layout/PageHeader";
import { StatusBadge } from "@/components/shared/StatusBadge";
import { downloadBlockedMessage, isDocumentDownloadAllowed } from "@/lib/api/documents";
import { authorizedBlobFetch, triggerBrowserDownload } from "@/lib/api/blob";
import { fetchPortalDocuments } from "@/lib/api/portal";
import { formatFileSize } from "@/lib/utils";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";

export default function PortalDocumentsPage() {
  const { data } = useQuery({
    queryKey: ["portal-documents"],
    queryFn: () => fetchPortalDocuments(),
  });

  const downloadMutation = useMutation({
    mutationFn: async (doc: { id: number; original_filename?: string | null }) => {
      const blob = await authorizedBlobFetch(`/api/v1/portal/documents/${doc.id}/download`);
      triggerBrowserDownload(blob, doc.original_filename ?? "document");
    },
    onError: (err: Error) => toast.error(err.message),
  });

  return (
    <div className="space-y-6">
      <PageHeader title="Documents" description="Files shared with you — internal drafts are never listed." />
      <div className="space-y-3">
        {(data?.data ?? []).map((doc) => {
          const canDownload = isDocumentDownloadAllowed(doc.scan_status);
          return (
          <Card key={doc.id}>
            <CardHeader className="flex flex-row items-center justify-between gap-3">
              <div>
                <CardTitle className="text-base">{doc.title}</CardTitle>
                <p className="text-xs text-muted capitalize">
                  {doc.category?.toString().replace(/_/g, " ")} · {formatFileSize(doc.file_size)}
                </p>
                <StatusBadge kind="scan" status={doc.scan_status} className="mt-2" />
              </div>
              <Button
                size="sm"
                variant="outline"
                disabled={downloadMutation.isPending || !canDownload}
                title={!canDownload ? downloadBlockedMessage(doc.scan_status) : undefined}
                onClick={() => downloadMutation.mutate(doc)}
              >
                <Download className="h-4 w-4" />
                Download
              </Button>
            </CardHeader>
            <CardContent className="text-sm text-muted">{doc.description ?? "—"}</CardContent>
          </Card>
        );
        })}
      </div>
    </div>
  );
}