"use client";

import { useQuery } from "@tanstack/react-query";
import Link from "next/link";
import { useState } from "react";
import { DocumentUploadDrawer } from "@/components/documents/DocumentUploadDrawer";
import { EmptyState } from "@/components/shared/EmptyState";
import { LoadingSkeleton } from "@/components/shared/LoadingSkeleton";
import { MatterSelector } from "@/components/shared/MatterSelector";
import { StatusBadge } from "@/components/shared/StatusBadge";
import { fetchDocuments, isDocumentDownloadAllowed, downloadDocumentFile, downloadBlockedMessage } from "@/lib/api/documents";
import { fetchInvoices } from "@/lib/api/finance";
import { formatFileSize, formatInr } from "@/lib/utils";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { toast } from "sonner";

export function ClientDocumentsTab({ clientId }: { clientId: number }) {
  const [matterId, setMatterId] = useState<number | null>(null);
  const [uploadOpen, setUploadOpen] = useState(false);

  const { data, isLoading } = useQuery({
    queryKey: ["documents", "client", clientId, matterId],
    queryFn: () =>
      fetchDocuments({
        client_id: clientId,
        ...(matterId ? { matter_id: matterId } : {}),
        page: 1,
      }),
  });

  if (isLoading) return <LoadingSkeleton rows={4} />;
  const rows = data?.data ?? [];

  return (
    <>
      <Card>
        <CardHeader className="flex flex-row flex-wrap items-center justify-between gap-2">
          <CardTitle className="text-base">Documents</CardTitle>
          <div className="flex flex-wrap items-center gap-2">
            <div className="w-[220px]">
              <MatterSelector
                value={matterId}
                clientId={clientId}
                onChange={setMatterId}
                placeholder="Filter by matter"
              />
            </div>
            <Button size="sm" onClick={() => setUploadOpen(true)}>
              Upload
            </Button>
          </div>
        </CardHeader>
        <CardContent>
          {rows.length ? (
            <ul className="divide-y divide-border text-sm">
              {rows.map((doc) => (
                <li key={doc.id} className="flex flex-wrap items-center justify-between gap-3 py-3">
                  <div>
                    <Link
                      href={`/documents/${doc.id}`}
                      className="font-medium text-heading hover:text-antique-gold"
                    >
                      {doc.title}
                    </Link>
                    <p className="text-xs text-muted">
                      {doc.original_filename ?? "—"} · {formatFileSize(doc.file_size)}
                    </p>
                  </div>
                  <div className="flex items-center gap-2">
                    <StatusBadge kind="scan" status={doc.scan_status} />
                    <Button
                      size="sm"
                      variant="outline"
                      onClick={() => {
                        if (!isDocumentDownloadAllowed(doc.scan_status)) {
                          toast.error(downloadBlockedMessage(doc.scan_status));
                          return;
                        }
                        downloadDocumentFile(doc.id, doc.original_filename || `document-${doc.id}`).catch(
                          (err: Error) => toast.error(err.message)
                        );
                      }}
                    >
                      Download
                    </Button>
                  </div>
                </li>
              ))}
            </ul>
          ) : (
            <EmptyState
              title="No documents"
              description="Upload pleadings or evidence linked to this client's matters."
            />
          )}
        </CardContent>
      </Card>
      <DocumentUploadDrawer
        open={uploadOpen}
        onOpenChange={setUploadOpen}
        defaultMatterId={matterId ?? undefined}
      />
    </>
  );
}

export function ClientFeesTab({ clientId }: { clientId: number }) {
  const [matterId, setMatterId] = useState<number | null>(null);

  const { data, isLoading } = useQuery({
    queryKey: ["invoices", "client", clientId, matterId],
    queryFn: () =>
      fetchInvoices({
        client_id: clientId,
        ...(matterId ? { matter_id: matterId } : {}),
        page: 1,
        per_page: 50,
      }),
  });

  if (isLoading) return <LoadingSkeleton rows={4} />;
  const invoices = data?.data ?? [];

  const totals = invoices.reduce(
    (acc, inv) => {
      acc.billed += Number.parseFloat(inv.total_amount || "0");
      acc.paid += Number.parseFloat(inv.amount_paid || "0");
      acc.outstanding += Number.parseFloat(inv.outstanding_amount || "0");
      return acc;
    },
    { billed: 0, paid: 0, outstanding: 0 }
  );

  return (
    <div className="space-y-4">
      <div className="grid gap-3 sm:grid-cols-3">
        <Summary label="Total billed" value={formatInr(totals.billed)} />
        <Summary label="Payments received" value={formatInr(totals.paid)} />
        <Summary label="Outstanding" value={formatInr(totals.outstanding)} />
      </div>

      <Card>
        <CardHeader className="flex flex-row flex-wrap items-center justify-between gap-2">
          <CardTitle className="text-base">Invoices</CardTitle>
          <div className="flex flex-wrap gap-2">
            <div className="w-[220px]">
              <MatterSelector
                value={matterId}
                clientId={clientId}
                onChange={setMatterId}
                placeholder="Filter by matter"
              />
            </div>
            <Button asChild size="sm" className="bg-antique-gold text-white hover:bg-hover-gold">
              <Link href={`/fees/invoices/new?client_id=${clientId}`}>Create invoice</Link>
            </Button>
            <Button asChild size="sm" variant="outline">
              <Link href={`/fees/payments?client_id=${clientId}`}>Record payment</Link>
            </Button>
          </div>
        </CardHeader>
        <CardContent>
          {invoices.length ? (
            <ul className="divide-y divide-border text-sm">
              {invoices.map((invoice) => (
                <li key={invoice.id} className="flex flex-wrap items-center justify-between gap-3 py-3">
                  <div>
                    <Link
                      href={`/fees/invoices/${invoice.id}`}
                      className="font-medium text-heading hover:text-antique-gold"
                    >
                      {invoice.invoice_number}
                    </Link>
                    <p className="text-xs text-muted">
                      {formatInr(invoice.total_amount)} · outstanding{" "}
                      {formatInr(invoice.outstanding_amount)}
                    </p>
                  </div>
                  <StatusBadge status={invoice.status} />
                </li>
              ))}
            </ul>
          ) : (
            <EmptyState
              title="No invoices"
              description="Create an invoice for this client from Fees & Accounts."
            />
          )}
        </CardContent>
      </Card>
    </div>
  );
}

function Summary({ label, value }: { label: string; value: string }) {
  return (
    <Card className="border-border bg-warm-secondary/30">
      <CardContent className="p-4">
        <p className="text-xs text-muted">{label}</p>
        <p className="mt-1 text-xl font-semibold tabular-nums text-heading">{value}</p>
      </CardContent>
    </Card>
  );
}
