"use client";

import { useQuery } from "@tanstack/react-query";
import { PageHeader } from "@/components/layout/PageHeader";
import { StatusBadge } from "@/components/shared/StatusBadge";
import { fetchPortalInvoices } from "@/lib/api/portal";
import { formatInr } from "@/lib/utils";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";

export default function PortalInvoicesPage() {
  const { data } = useQuery({
    queryKey: ["portal-invoices"],
    queryFn: () => fetchPortalInvoices(),
  });

  return (
    <div className="space-y-6">
      <PageHeader title="Invoices" description="Finalized bills shared with your account." />
      <div className="space-y-3">
        {(data?.data ?? []).map((invoice) => (
          <Card key={invoice.id}>
            <CardHeader className="flex flex-row items-center justify-between">
              <div>
                <CardTitle className="text-base">{invoice.invoice_number}</CardTitle>
                <p className="text-xs text-muted">Due {invoice.due_date ?? "—"}</p>
              </div>
              <StatusBadge status={invoice.status} />
            </CardHeader>
            <CardContent className="text-sm">
              <p className="font-medium text-heading tabular-nums">{formatInr(invoice.total_amount)}</p>
              <p className="text-xs text-muted">Outstanding {formatInr(invoice.outstanding_amount)}</p>
            </CardContent>
          </Card>
        ))}
      </div>
    </div>
  );
}