"use client";

import { useQuery } from "@tanstack/react-query";
import Link from "next/link";
import { useState } from "react";
import { Plus } from "lucide-react";
import { DocumentUploadDrawer } from "@/components/documents/DocumentUploadDrawer";
import { EmptyState } from "@/components/shared/EmptyState";
import { StatusBadge } from "@/components/shared/StatusBadge";
import { LoadingSkeleton } from "@/components/shared/LoadingSkeleton";
import { fetchDocuments, fetchGeneratedDocuments } from "@/lib/api/documents";
import { formatFileSize } from "@/lib/utils";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";

export function MatterDocumentsTab({ matterId }: { matterId: number }) {
  const [uploadOpen, setUploadOpen] = useState(false);

  const { data, isLoading } = useQuery({
    queryKey: ["documents", "matter", matterId],
    queryFn: () => fetchDocuments({ matter_id: matterId, page: 1 }),
  });

  const { data: drafts, isLoading: draftsLoading } = useQuery({
    queryKey: ["generated-documents", "matter", matterId],
    queryFn: () => fetchGeneratedDocuments({ matter_id: matterId, page: 1 }),
  });

  if (isLoading || draftsLoading) return <LoadingSkeleton rows={4} />;

  const rows = data?.data ?? [];
  const draftRows = drafts?.data ?? [];

  return (
    <>
      <Card>
        <CardHeader className="flex flex-row items-center justify-between">
          <CardTitle className="text-base">Uploaded documents</CardTitle>
          <Button size="sm" onClick={() => setUploadOpen(true)}>
            <Plus className="h-4 w-4" />
            Upload
          </Button>
        </CardHeader>
        <CardContent>
          {rows.length ? (
            <ul className="divide-y divide-border">
              {rows.map((doc) => (
                <li key={doc.id} className="flex items-center justify-between gap-3 py-3 text-sm">
                  <div>
                    <Link
                      href={`/documents/${doc.id}`}
                      className="font-medium text-heading hover:text-antique-gold"
                    >
                      {doc.title}
                    </Link>
                    <p className="text-xs text-muted capitalize">
                      {doc.category?.toString().replace(/_/g, " ")} ·{" "}
                      {formatFileSize(doc.file_size)}
                    </p>
                  </div>
                  <div className="flex flex-col items-end gap-1">
                    <StatusBadge kind="scan" status={doc.scan_status} />
                    <span className="text-xs text-muted">{doc.versions_count ?? 1} v</span>
                  </div>
                </li>
              ))}
            </ul>
          ) : (
            <EmptyState
              title="No uploaded documents"
              description="Upload pleadings and evidence for this matter."
              action={
                <Button size="sm" onClick={() => setUploadOpen(true)}>
                  Upload document
                </Button>
              }
            />
          )}
        </CardContent>
      </Card>

      <Card>
        <CardHeader className="flex flex-row items-center justify-between">
          <CardTitle className="text-base">Generated drafts</CardTitle>
          <Button asChild size="sm" variant="outline">
            <Link href="/documents/templates">Use template</Link>
          </Button>
        </CardHeader>
        <CardContent>
          {draftRows.length ? (
            <ul className="divide-y divide-border">
              {draftRows.map((draft) => (
                <li key={draft.id} className="flex items-center justify-between gap-3 py-3 text-sm">
                  <div>
                    <Link
                      href={`/documents/generated/${draft.id}`}
                      className="font-medium text-heading hover:text-antique-gold"
                    >
                      {draft.title}
                    </Link>
                    <p className="text-xs text-muted">
                      {draft.template?.name ?? "Template"} ·{" "}
                      {draft.updated_at
                        ? new Date(draft.updated_at).toLocaleDateString("en-IN")
                        : "—"}
                    </p>
                  </div>
                  <StatusBadge status={draft.status} />
                </li>
              ))}
            </ul>
          ) : (
            <EmptyState
              title="No generated drafts"
              description="Create a Legal Notice or other template draft for this matter."
              action={
                <Button asChild size="sm" variant="outline">
                  <Link href="/documents/templates">Open templates</Link>
                </Button>
              }
            />
          )}
        </CardContent>
      </Card>

      <DocumentUploadDrawer
        open={uploadOpen}
        onOpenChange={setUploadOpen}
        defaultMatterId={matterId}
      />
    </>
  );
}
