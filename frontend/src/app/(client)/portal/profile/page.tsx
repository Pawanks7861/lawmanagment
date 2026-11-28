"use client";

import { useQuery } from "@tanstack/react-query";
import { PageHeader } from "@/components/layout/PageHeader";
import { fetchPortalProfile } from "@/lib/api/portal";
import { useSession } from "@/lib/auth/session";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";

export default function PortalProfilePage() {
  const { data: session } = useSession();
  const { data: profile } = useQuery({
    queryKey: ["portal-profile"],
    queryFn: fetchPortalProfile,
  });

  const user = session?.user;

  return (
    <div className="space-y-6">
      <PageHeader title="Profile" description="Your portal contact details." />
      <Card>
        <CardHeader>
          <CardTitle className="text-base">Account</CardTitle>
        </CardHeader>
        <CardContent className="space-y-2 text-sm">
          <p>
            <span className="text-muted">Name: </span>
            <span className="text-heading">{user?.name}</span>
          </p>
          <p>
            <span className="text-muted">Email: </span>
            <span className="text-heading">{user?.email}</span>
          </p>
          {profile && typeof profile === "object" ? (
            <pre className="mt-4 rounded-md bg-warm-secondary/50 p-3 text-xs overflow-auto">
              {JSON.stringify(profile, null, 2)}
            </pre>
          ) : null}
        </CardContent>
      </Card>
    </div>
  );
}