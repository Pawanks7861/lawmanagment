"use client";

import { useQuery } from "@tanstack/react-query";
import { useRouter } from "next/navigation";
import { useEffect } from "react";
import { CaseStatusChart } from "@/components/dashboard/CaseStatusChart";
import { FeesSummaryChart } from "@/components/dashboard/FeesSummaryChart";
import { HeroBanner } from "@/components/dashboard/HeroBanner";
import { MyCalendar } from "@/components/dashboard/MyCalendar";
import { PracticeAnalyticsPanel } from "@/components/dashboard/PracticeAnalyticsPanel";
import { PracticeOverviewCard } from "@/components/dashboard/PracticeOverviewCard";
import { QuickActions } from "@/components/dashboard/QuickActions";
import { RecentActivities } from "@/components/dashboard/RecentActivities";
import { StatCard, StatCardSkeleton } from "@/components/dashboard/StatCard";
import { UpcomingHearings } from "@/components/dashboard/UpcomingHearings";
import { fetchDashboard } from "@/lib/api/dashboard";
import { fetchCourtUpdatesAttention } from "@/lib/api/integrations";
import { ApiError } from "@/lib/api/client";
import { useSession } from "@/lib/auth/session";
import { Badge } from "@/components/ui/badge";
import { Skeleton } from "@/components/ui/skeleton";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import Link from "next/link";
import type { StatItem } from "@/types/dashboard";

export default function DashboardPage() {
  const { data: session } = useSession();
  const router = useRouter();

  const { data, isLoading, error } = useQuery({
    queryKey: ["dashboard"],
    queryFn: fetchDashboard,
    retry: (failureCount, err) => {
      if (err instanceof ApiError && err.status === 401) return false;
      return failureCount < 1;
    },
  });

  const { data: courtUpdates } = useQuery({
    queryKey: ["dashboard-court-updates"],
    queryFn: fetchCourtUpdatesAttention,
  });

  useEffect(() => {
    if (error instanceof ApiError && error.status === 401) {
      router.replace("/login");
    }
  }, [error, router]);

  return (
    <div className="space-y-6">
      {data?.source === "mock" ? (
        <Badge variant="secondary" className="text-[10px]">
          Showing sample data — API unavailable or partial
        </Badge>
      ) : null}

      <HeroBanner userName={session?.user.name} />

      {(courtUpdates?.data?.pending_count ?? 0) > 0 ||
      (courtUpdates?.data?.failed_syncs?.length ?? 0) > 0 ? (
        <Card className="border-border bg-warm-secondary/30">
          <CardHeader className="pb-2">
            <CardTitle className="text-base">Court Updates Requiring Attention</CardTitle>
          </CardHeader>
          <CardContent className="space-y-1 text-sm text-muted">
            <p>
              {courtUpdates?.data.pending_count ?? 0} change(s) awaiting review ·{" "}
              {courtUpdates?.data.new_orders_pending ?? 0} new order(s) ·{" "}
              {courtUpdates?.data.failed_syncs?.length ?? 0} failed sync(s)
            </p>
            <p className="text-xs">
              Provider updates are not official confirmation. Review on the case Court Updates tab.{" "}
              <Link href="/settings/integrations" className="text-antique-gold hover:underline">
                Integration settings
              </Link>
            </p>
          </CardContent>
        </Card>
      ) : null}

      <DashboardStats isLoading={isLoading} stats={data?.stats} />

      <PracticeAnalyticsPanel />

      <div className="grid gap-4 xl:grid-cols-12">
        <div className="xl:col-span-3">
          <MyCalendar marks={data?.calendarMarks} />
        </div>
        <div className="xl:col-span-3">
          {data ? (
            <UpcomingHearings hearings={data.hearings} />
          ) : (
            <BlockSkeleton />
          )}
        </div>
        <div className="xl:col-span-3">
          <QuickActions />
        </div>
        <div className="xl:col-span-3">
          {data ? (
            <RecentActivities items={data.activities} />
          ) : (
            <BlockSkeleton />
          )}
        </div>
      </div>

      <div className="grid gap-4 lg:grid-cols-3">
        {data ? (
          <CaseStatusChart data={data.caseStatus} />
        ) : (
          <BlockSkeleton />
        )}
        {data ? (
          <FeesSummaryChart data={data.feesSummary} />
        ) : (
          <BlockSkeleton />
        )}
        <PracticeOverviewCard />
      </div>
    </div>
  );
}

function DashboardStats({
  isLoading,
  stats,
}: {
  isLoading: boolean;
  stats?: StatItem[];
}) {
  return (
    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
      {isLoading
        ? Array.from({ length: 5 }).map((_, i) => <StatCardSkeleton key={i} />)
        : stats?.map((stat) => <StatCard key={stat.key} stat={stat} />)}
    </div>
  );
}

function BlockSkeleton() {
  return (
    <Card className="h-full min-h-[280px]">
      <CardContent className="space-y-3 p-6">
        <Skeleton className="h-5 w-32" />
        <Skeleton className="h-40 w-full" />
        <Skeleton className="h-4 w-2/3" />
      </CardContent>
    </Card>
  );
}