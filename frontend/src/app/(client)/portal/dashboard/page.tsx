"use client";

import { useQuery } from "@tanstack/react-query";
import Link from "next/link";
import { PageHeader } from "@/components/layout/PageHeader";
import { StatCard, StatCardSkeleton } from "@/components/dashboard/StatCard";
import { fetchPortalDashboard } from "@/lib/api/portal";
import { Button } from "@/components/ui/button";
import type { StatItem } from "@/types/dashboard";

export default function PortalDashboardPage() {
  const { data, isLoading } = useQuery({
    queryKey: ["portal-dashboard"],
    queryFn: fetchPortalDashboard,
  });

  const stats: StatItem[] = data
    ? [
        { key: "matters", label: "My matters", value: data.matters_count, change: "Active", trend: "neutral" },
        {
          key: "documents",
          label: "Shared documents",
          value: data.shared_documents_count,
          change: "Available to you",
          trend: "neutral",
        },
        {
          key: "hearings",
          label: "Upcoming hearings",
          value: data.upcoming_hearings_count,
          change: "Approved for portal",
          trend: "neutral",
        },
        {
          key: "tasks",
          label: "Client updates",
          value: data.updates_count,
          change: "From your advocate",
          trend: "neutral",
        },
      ]
    : [];

  return (
    <div className="space-y-6">
      <PageHeader
        title="Your case dashboard"
        description="Approved matters, hearings, and documents — no internal chamber notes."
      />
      <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        {isLoading
          ? Array.from({ length: 4 }).map((_, i) => <StatCardSkeleton key={i} />)
          : stats.map((stat) => <StatCard key={stat.key} stat={stat} />)}
      </div>
      <PortalQuickLinks />
    </div>
  );
}

function PortalQuickLinks() {
  return (
    <div className="flex flex-wrap gap-2">
      <Button asChild variant="outline">
        <Link href="/portal/matters">View matters</Link>
      </Button>
      <Button asChild variant="outline">
        <Link href="/portal/documents">Documents</Link>
      </Button>
      <Button asChild variant="outline">
        <Link href="/portal/messages">Messages</Link>
      </Button>
    </div>
  );
}