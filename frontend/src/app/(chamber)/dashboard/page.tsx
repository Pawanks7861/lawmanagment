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
import { AlertBanner } from "@/components/layout/AlertBanner";
import { fetchDashboard } from "@/lib/api/dashboard";
import { fetchCourtUpdatesAttention } from "@/lib/api/integrations";
import { ApiError } from "@/lib/api/client";
import { useSession } from "@/lib/auth/session";
import { Badge } from "@/components/ui/badge";
import { Skeleton } from "@/components/ui/skeleton";
import { Card, CardContent } from "@/components/ui/card";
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
    <div className="space-y-5">
      {data?.source === "mock" ? (
        <Badge variant="secondary" className="text-[10px]">
          Showing sample data — API unavailable or partial
        </Badge>
      ) : null}

      <HeroBanner userName={session?.user.name} />

      {(courtUpdates?.data?.pending_count ?? 0) > 0 ||
      (courtUpdates?.data?.failed_syncs?.length ?? 0) > 0 ? (
        <AlertBanner tone="info" actionHref="/settings/integrations" actionLabel="Integration settings">
          Court updates requiring attention: {courtUpdates?.data.pending_count ?? 0} pending
          change(s), {courtUpdates?.data.new_orders_pending ?? 0} new order(s),{" "}
          {courtUpdates?.data.failed_syncs?.length ?? 0} failed sync(s). Provider updates are not
          official confirmation.
        </AlertBanner>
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