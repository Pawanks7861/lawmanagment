"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import Link from "next/link";
import { useParams, useRouter } from "next/navigation";
import { toast } from "sonner";
import { InvoiceForm } from "@/components/finance/InvoiceForm";
import { PageHeader } from "@/components/layout/PageHeader";
import { EmptyState } from "@/components/shared/EmptyState";
import { LoadingSkeleton } from "@/components/shared/LoadingSkeleton";
import { Button } from "@/components/ui/button";
import { fetchInvoice, updateInvoice } from "@/lib/api/finance";
import { toastTransitionError } from "@/lib/api/transition-errors";
import type { InvoiceInput } from "@/types/api";

export default function EditInvoicePage() {
  const params = useParams();
  const id = params.id as string;
  const router = useRouter();
  const queryClient = useQueryClient();

  const { data: invoice, isLoading } = useQuery({
    queryKey: ["invoice", id],
    queryFn: () => fetchInvoice(id),
  });

  const mutation = useMutation({
    mutationFn: (payload: InvoiceInput) => updateInvoice(id, payload),
    onSuccess: (updated) => {
      toast.success("Draft invoice updated");
      queryClient.invalidateQueries({ queryKey: ["invoice", id] });
      router.push(`/fees/invoices/${updated.id}`);
    },
    onError: (err: Error) => toast.error(toastTransitionError(err)),
  });

  if (isLoading) return <LoadingSkeleton rows={8} />;
  if (!invoice) return <EmptyState title="Invoice not found" />;
  if (invoice.status !== "draft") {
    return (
      <EmptyState
        title="Only drafts can be edited"
        description="Finalized invoices cannot have line items changed. Create a new invoice or record payments instead."
        action={
          <Button asChild variant="outline" size="sm">
            <Link href={`/fees/invoices/${id}`}>Back to invoice</Link>
          </Button>
        }
      />
    );
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title={`Edit ${invoice.invoice_number}`}
        description="Update draft line items and totals."
      />
      <InvoiceForm
        initial={invoice}
        submitting={mutation.isPending}
        onCancel={() => router.push(`/fees/invoices/${id}`)}
        onSubmit={(payload) => mutation.mutate(payload)}
        submitLabel="Update draft"
      />
    </div>
  );
}
