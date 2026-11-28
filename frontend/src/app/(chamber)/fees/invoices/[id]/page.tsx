"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import Link from "next/link";
import { useParams } from "next/navigation";
import { useState } from "react";
import { toast } from "sonner";
import { RecordPaymentDrawer } from "@/components/finance/RecordPaymentDrawer";
import { PageHeader } from "@/components/layout/PageHeader";
import { LoadingSkeleton } from "@/components/shared/LoadingSkeleton";
import { StatusBadge } from "@/components/shared/StatusBadge";
import { fetchInvoice, finalizeInvoice, voidInvoice } from "@/lib/api/finance";
import { toastTransitionError } from "@/lib/api/transition-errors";
import { pdfExports } from "@/lib/api/exports";
import { formatInr } from "@/lib/utils";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";

export default function InvoiceDetailPage() {
  const params = useParams();
  const id = params.id as string;
  const queryClient = useQueryClient();
  const [paymentOpen, setPaymentOpen] = useState(false);

  const { data: invoice, isLoading } = useQuery({
    queryKey: ["invoice", id],
    queryFn: () => fetchInvoice(id),
  });

  const finalizeMutation = useMutation({
    mutationFn: () => finalizeInvoice(id),
    onSuccess: () => {
      toast.success("Invoice finalized");
      queryClient.invalidateQueries({ queryKey: ["invoice", id] });
      queryClient.invalidateQueries({ queryKey: ["invoices"] });
    },
    onError: (err: Error) => toast.error(toastTransitionError(err)),
  });

  const voidMutation = useMutation({
    mutationFn: () => {
      const reason = window.prompt("Reason for voiding this invoice?");
      if (!reason?.trim()) throw new Error("A reason is required.");
      return voidInvoice(id, reason.trim());
    },
    onSuccess: () => {
      toast.success("Invoice voided");
      queryClient.invalidateQueries({ queryKey: ["invoice", id] });
      queryClient.invalidateQueries({ queryKey: ["invoices"] });
    },
    onError: (err: Error) => toast.error(toastTransitionError(err)),
  });

  if (isLoading) return <LoadingSkeleton rows={8} />;
  if (!invoice) return null;

  const canRecordPayment =
    ["finalized", "partially_paid"].includes(invoice.status) &&
    Number.parseFloat(invoice.outstanding_amount || "0") > 0;

  return (
    <div className="space-y-6">
      <PageHeader
        title={invoice.invoice_number}
        description={[
          invoice.client?.name,
          invoice.matter ? `${invoice.matter.matter_number} · ${invoice.matter.title}` : null,
          invoice.invoice_date ? `Dated ${invoice.invoice_date}` : null,
          invoice.due_date ? `Due ${invoice.due_date}` : null,
        ]
          .filter(Boolean)
          .join(" · ")}
        action={
          <div className="flex flex-wrap items-center gap-2">
            <StatusBadge status={invoice.status} />
            {invoice.status === "draft" ? (
              <Button asChild size="sm" variant="outline">
                <Link href={`/fees/invoices/${invoice.id}/edit`}>Edit draft</Link>
              </Button>
            ) : null}
            {invoice.available_actions?.includes("finalize") ? (
              <Button
                size="sm"
                className="bg-antique-gold text-white hover:bg-hover-gold"
                disabled={finalizeMutation.isPending}
                onClick={() => finalizeMutation.mutate()}
              >
                Finalize invoice
              </Button>
            ) : null}
            {invoice.status !== "draft" && invoice.status !== "void" ? (
              <Button
                size="sm"
                variant="outline"
                onClick={() =>
                  pdfExports.invoice(invoice.id, invoice.invoice_number).catch((err: Error) =>
                    toast.error(err.message)
                  )
                }
              >
                Download PDF
              </Button>
            ) : null}
            {canRecordPayment ? (
              <Button
                size="sm"
                className="bg-antique-gold text-white hover:bg-hover-gold"
                onClick={() => setPaymentOpen(true)}
              >
                + Record payment
              </Button>
            ) : null}
            {invoice.available_actions?.includes("void") ? (
              <Button
                size="sm"
                variant="outline"
                disabled={voidMutation.isPending}
                onClick={() => voidMutation.mutate()}
              >
                Void
              </Button>
            ) : null}
            <Button asChild variant="outline" size="sm">
              <Link href="/fees/invoices">All invoices</Link>
            </Button>
          </div>
        }
      />

      <div className="grid gap-4 md:grid-cols-3">
        <SummaryCard label="Total invoice" value={formatInr(invoice.total_amount)} />
        <SummaryCard label="Amount received" value={formatInr(invoice.amount_paid)} />
        <SummaryCard label="Outstanding balance" value={formatInr(invoice.outstanding_amount)} />
      </div>

      <div className="grid gap-4 lg:grid-cols-2">
        <Card>
          <CardHeader>
            <CardTitle className="text-base">Invoice items</CardTitle>
          </CardHeader>
          <CardContent>
            <ul className="divide-y divide-border text-sm">
              {(invoice.items ?? []).map((item, index) => (
                <li key={item.id ?? index} className="flex justify-between gap-4 py-2">
                  <div>
                    <p className="font-medium text-heading">{item.description}</p>
                    <p className="text-xs text-muted">
                      Qty {item.quantity ?? "1"} × {formatInr(item.unit_price)}
                      {item.line_type ? ` · ${item.line_type.replaceAll("_", " ")}` : ""}
                    </p>
                  </div>
                  <span className="tabular-nums text-heading">
                    {formatInr(item.amount ?? item.unit_price)}
                  </span>
                </li>
              ))}
            </ul>
          </CardContent>
        </Card>

        <Card>
          <CardHeader>
            <CardTitle className="text-base">Tax & totals</CardTitle>
          </CardHeader>
          <CardContent className="space-y-2 text-sm">
            <Row label="Subtotal" value={formatInr(invoice.subtotal)} />
            <Row label="Discount" value={formatInr(invoice.discount_amount)} />
            <Row label="Tax / GST" value={formatInr(invoice.tax_amount)} />
            <Row label="Grand total" value={formatInr(invoice.total_amount)} bold />
            {invoice.notes ? (
              <div className="border-t border-border pt-3">
                <p className="text-xs text-muted">Notes</p>
                <p className="mt-1 text-body">{invoice.notes}</p>
              </div>
            ) : null}
            {invoice.void_reason ? (
              <div className="border-t border-border pt-3">
                <p className="text-xs text-muted">Void reason</p>
                <p className="mt-1 text-body">{invoice.void_reason}</p>
              </div>
            ) : null}
          </CardContent>
        </Card>
      </div>

      <Card>
        <CardHeader className="flex flex-row items-center justify-between">
          <CardTitle className="text-base">Payment history</CardTitle>
          <Button asChild variant="outline" size="sm">
            <Link href="/fees/payments">View all payments</Link>
          </Button>
        </CardHeader>
        <CardContent>
          {(invoice.payment_allocations ?? []).length === 0 ? (
            <p className="text-sm text-muted">No payments recorded against this invoice yet.</p>
          ) : (
            <ul className="divide-y divide-border text-sm">
              {(invoice.payment_allocations ?? []).map((allocation) => (
                <li key={allocation.id} className="flex flex-wrap items-center justify-between gap-2 py-3">
                  <div>
                    <p className="font-medium text-heading">
                      {allocation.payment?.payment_number ?? `Payment #${allocation.payment_id}`}
                    </p>
                    <p className="text-xs text-muted">
                      {[
                        allocation.payment?.payment_date,
                        allocation.payment?.payment_method?.replaceAll("_", " "),
                        allocation.payment?.reference,
                        allocation.payment?.receipt_number
                          ? `Receipt ${allocation.payment.receipt_number}`
                          : null,
                      ]
                        .filter(Boolean)
                        .join(" · ")}
                    </p>
                  </div>
                  <div className="flex items-center gap-2">
                    <span className="tabular-nums font-medium text-heading">
                      {formatInr(allocation.amount)}
                    </span>
                    {allocation.payment?.id ? (
                      <Button
                        size="sm"
                        variant="outline"
                        onClick={() =>
                          pdfExports
                            .paymentReceipt(allocation.payment!.id)
                            .catch((err: Error) => toast.error(err.message))
                        }
                      >
                        Receipt PDF
                      </Button>
                    ) : null}
                  </div>
                </li>
              ))}
            </ul>
          )}
        </CardContent>
      </Card>

      <RecordPaymentDrawer
        invoice={invoice}
        open={paymentOpen}
        onOpenChange={setPaymentOpen}
      />
    </div>
  );
}

function SummaryCard({ label, value }: { label: string; value: string }) {
  return (
    <Card className="border-border bg-warm-secondary/30">
      <CardContent className="p-5">
        <p className="text-xs text-muted">{label}</p>
        <p className="mt-2 text-2xl font-semibold tabular-nums text-heading">{value}</p>
      </CardContent>
    </Card>
  );
}

function Row({
  label,
  value,
  bold,
}: {
  label: string;
  value: string;
  bold?: boolean;
}) {
  return (
    <div className="flex items-center justify-between">
      <span className="text-muted">{label}</span>
      <span className={bold ? "font-semibold tabular-nums text-heading" : "tabular-nums text-heading"}>
        {value}
      </span>
    </div>
  );
}
