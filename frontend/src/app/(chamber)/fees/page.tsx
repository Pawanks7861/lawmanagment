"use client";

import { useQuery } from "@tanstack/react-query";
import Link from "next/link";
import { PageHeader } from "@/components/layout/PageHeader";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Button } from "@/components/ui/button";
import { fetchFeeCollectionsReport, fetchOutstandingPaymentsReport } from "@/lib/api/finance";
import { formatInr } from "@/lib/utils";
import { LoadingSkeleton } from "@/components/shared/LoadingSkeleton";

const links = [
  { href: "/fees/agreements", label: "Fee agreements" },
  { href: "/fees/entries", label: "Fee entries" },
  { href: "/fees/invoices", label: "Invoices" },
  { href: "/fees/payments", label: "Payments" },
  { href: "/fees/expenses", label: "Matter expenses" },
];

export default function FeesPage() {
  const { data: collections, isLoading: loadingCollections } = useQuery({
    queryKey: ["fee-collections-report"],
    queryFn: () => fetchFeeCollectionsReport(),
  });
  const { data: outstanding, isLoading: loadingOutstanding } = useQuery({
    queryKey: ["outstanding-report"],
    queryFn: () => fetchOutstandingPaymentsReport(),
  });

  if (loadingCollections || loadingOutstanding) return <LoadingSkeleton rows={5} />;

  return (
    <div className="space-y-6">
      <PageHeader title="Fee ledger" description="Professional fees, receipts, and chamber billing." />

      <div className="grid gap-4 sm:grid-cols-2">
        <Card className="border-antique-gold/20 bg-gradient-to-br from-card to-warm-secondary/40">
          <CardHeader>
            <CardTitle className="text-base text-heading">Collected</CardTitle>
          </CardHeader>
          <CardContent>
            <p className="text-3xl font-semibold tabular-nums text-heading">
              {formatInr(collections?.result.payments_received)}
            </p>
            <p className="mt-1 text-xs text-muted">
              {collections?.result.payment_count ?? 0} payments recorded
            </p>
          </CardContent>
        </Card>
        <Card className="border-antique-gold/20 bg-gradient-to-br from-card to-warm-secondary/40">
          <CardHeader>
            <CardTitle className="text-base text-heading">Outstanding</CardTitle>
          </CardHeader>
          <CardContent>
            <p className="text-3xl font-semibold tabular-nums text-heading">
              {formatInr(outstanding?.result.total_outstanding)}
            </p>
            <p className="mt-1 text-xs text-muted">
              {outstanding?.result.invoice_count ?? 0} open invoices
            </p>
          </CardContent>
        </Card>
      </div>

      <Card>
        <CardHeader>
          <CardTitle className="text-base">Modules</CardTitle>
        </CardHeader>
        <CardContent className="flex flex-wrap gap-2">
          {links.map((link) => (
            <Button key={link.href} asChild variant="outline" size="sm">
              <Link href={link.href}>{link.label}</Link>
            </Button>
          ))}
        </CardContent>
      </Card>
    </div>
  );
}