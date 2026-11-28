"use client";

import { useQuery } from "@tanstack/react-query";
import { PageHeader } from "@/components/layout/PageHeader";
import { fetchPortalHearings } from "@/lib/api/portal";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";

export default function PortalHearingsPage() {
  const { data } = useQuery({
    queryKey: ["portal-hearings"],
    queryFn: () => fetchPortalHearings(),
  });

  return (
    <div className="space-y-6">
      <PageHeader title="Hearings" description="Approved upcoming hearings only." />
      <div className="space-y-3">
        {(data?.data ?? []).map((hearing) => (
          <Card key={hearing.id}>
            <CardHeader>
              <CardTitle className="text-base">{hearing.title}</CardTitle>
            </CardHeader>
            <CardContent className="text-sm text-muted">
              {hearing.scheduled_at} · {hearing.court?.name ?? hearing.court_name ?? "Court TBD"}
            </CardContent>
          </Card>
        ))}
      </div>
    </div>
  );
}