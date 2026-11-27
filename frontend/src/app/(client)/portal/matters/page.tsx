"use client";

import { useQuery } from "@tanstack/react-query";
import { PageHeader } from "@/components/layout/PageHeader";
import { fetchPortalMatters } from "@/lib/api/portal";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { StatusBadge } from "@/components/shared/StatusBadge";

export default function PortalMattersPage() {
  const { data } = useQuery({
    queryKey: ["portal-matters"],
    queryFn: () => fetchPortalMatters(),
  });

  return (
    <div className="space-y-6">
      <PageHeader title="My matters" description="Matters shared with your portal account." />
      <div className="grid gap-4">
        {(data?.data ?? []).map((matter) => (
          <Card key={matter.id}>
            <CardHeader className="flex flex-row items-start justify-between">
              <div>
                <CardTitle className="text-base">{matter.title}</CardTitle>
                <p className="text-xs text-muted">{matter.matter_number}</p>
              </div>
              <StatusBadge status={matter.status} />
            </CardHeader>
            <CardContent className="text-sm text-muted">{matter.description ?? "—"}</CardContent>
          </Card>
        ))}
      </div>
    </div>
  );
}