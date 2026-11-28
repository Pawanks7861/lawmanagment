"use client";

import { useMutation } from "@tanstack/react-query";
import { useRouter, useSearchParams } from "next/navigation";
import { Suspense } from "react";
import { toast } from "sonner";
import { InvoiceForm } from "@/components/finance/InvoiceForm";
import { PageHeader } from "@/components/layout/PageHeader";
import { createInvoice } from "@/lib/api/finance";
import { toastTransitionError } from "@/lib/api/transition-errors";
import type { InvoiceInput } from "@/types/api";

function NewInvoiceInner() {
  const router = useRouter();
  const searchParams = useSearchParams();
  const defaultClientId = searchParams.get("client_id")
    ? Number(searchParams.get("client_id"))
    : null;

  const mutation = useMutation({
    mutationFn: (payload: InvoiceInput) => createInvoice(payload),
    onSuccess: (invoice) => {
      toast.success(`Draft ${invoice.invoice_number} created`);
      router.push(`/fees/invoices/${invoice.id}`);
    },
    onError: (err: Error) => toast.error(toastTransitionError(err)),
  });

  return (
    <div className="space-y-6">
      <PageHeader
        title="Create invoice"
        description="Draft a chamber invoice. Finalize from the detail page when ready."
      />
      <InvoiceForm
        defaultClientId={defaultClientId && !Number.isNaN(defaultClientId) ? defaultClientId : null}
        submitting={mutation.isPending}
        onCancel={() => router.push("/fees/invoices")}
        onSubmit={(payload) => mutation.mutate(payload)}
        submitLabel="Save as draft"
      />
    </div>
  );
}

export default function NewInvoicePage() {
  return (
    <Suspense fallback={<p className="text-sm text-muted">Loading…</p>}>
      <NewInvoiceInner />
    </Suspense>
  );
}
