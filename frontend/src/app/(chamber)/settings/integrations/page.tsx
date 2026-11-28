"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import Link from "next/link";
import { toast } from "sonner";
import { PageHeader } from "@/components/layout/PageHeader";
import { EmptyState } from "@/components/shared/EmptyState";
import { LoadingSkeleton } from "@/components/shared/LoadingSkeleton";
import { StatusBadge } from "@/components/shared/StatusBadge";
import {
  createIntegration,
  disableIntegration,
  enableIntegration,
  fetchIntegrationCatalog,
  fetchIntegrations,
  testIntegration,
} from "@/lib/api/integrations";
import { ApiError } from "@/lib/api/client";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";

export default function CourtIntegrationsSettingsPage() {
  const queryClient = useQueryClient();

  const { data: catalog, isLoading: catalogLoading } = useQuery({
    queryKey: ["integrations-catalog"],
    queryFn: fetchIntegrationCatalog,
  });

  const { data: connections, isLoading } = useQuery({
    queryKey: ["integrations"],
    queryFn: fetchIntegrations,
  });

  const createMutation = useMutation({
    mutationFn: (provider: string) =>
      createIntegration({
        provider,
        name: catalog?.find((c) => c.key === provider)?.label ?? provider,
      }),
    onSuccess: () => {
      toast.success("Provider connection created");
      queryClient.invalidateQueries({ queryKey: ["integrations"] });
    },
    onError: (err: Error) => toast.error(err instanceof ApiError ? err.message : err.message),
  });

  const testMutation = useMutation({
    mutationFn: (id: number) => testIntegration(id),
    onSuccess: (res) => {
      if (res.meta?.connected) toast.success(res.meta.message ?? "Connected");
      else toast.error(res.data.last_error ?? res.meta?.message ?? "Connection test failed");
      queryClient.invalidateQueries({ queryKey: ["integrations"] });
    },
    onError: (err: Error) => toast.error(err.message),
  });

  if (isLoading || catalogLoading) return <LoadingSkeleton rows={5} />;

  return (
    <div className="space-y-6">
      <PageHeader
        title="Court Integrations"
        description="Configure authorized court-data providers. Manual and file import remain available without live APIs. Mock data is test-only."
        action={
          <Button asChild variant="outline" size="sm">
            <Link href="/settings">Back to settings</Link>
          </Button>
        }
      />

      <Card>
        <CardHeader>
          <CardTitle className="text-base">Available providers</CardTitle>
        </CardHeader>
        <CardContent className="space-y-3">
          {(catalog ?? []).map((provider) => (
            <div
              key={provider.key}
              className="flex flex-wrap items-start justify-between gap-3 rounded-lg border border-border bg-warm-secondary/20 p-3"
            >
              <div className="max-w-xl space-y-1 text-sm">
                <p className="font-medium text-heading">{provider.label}</p>
                <p className="text-xs text-muted">{provider.notes}</p>
                <p className="text-xs text-muted">
                  Type: {provider.type}
                  {provider.is_live_court ? " · live-capable" : " · not a live court feed"}
                  {provider.is_test_data ? " · test data" : ""}
                  {provider.pending_configuration ? " · pending configuration" : ""}
                </p>
              </div>
              <Button
                size="sm"
                variant="outline"
                disabled={createMutation.isPending}
                onClick={() => createMutation.mutate(provider.key)}
              >
                Configure
              </Button>
            </div>
          ))}
        </CardContent>
      </Card>

      <Card>
        <CardHeader>
          <CardTitle className="text-base">Configured connections</CardTitle>
        </CardHeader>
        <CardContent>
          {(connections ?? []).length ? (
            <ul className="divide-y divide-border text-sm">
              {(connections ?? []).map((row) => (
                <li key={row.id} className="flex flex-wrap items-center justify-between gap-3 py-3">
                  <div>
                    <p className="font-medium text-heading">{row.name}</p>
                    <p className="text-xs text-muted">
                      {row.provider} · {row.provider_type}
                      {row.is_test_data ? " · test data" : ""}
                      {row.is_live_court ? " · live-capable" : ""}
                    </p>
                    {row.last_error ? (
                      <p className="mt-1 text-xs text-red-700">{row.last_error}</p>
                    ) : null}
                  </div>
                  <div className="flex flex-wrap items-center gap-2">
                    <StatusBadge status={row.status} />
                    <Button
                      size="sm"
                      className="bg-antique-gold text-white hover:bg-hover-gold"
                      disabled={testMutation.isPending}
                      onClick={() => testMutation.mutate(row.id)}
                    >
                      Test Connection
                    </Button>
                    {row.status === "disabled" ? (
                      <Button
                        size="sm"
                        variant="outline"
                        onClick={() =>
                          enableIntegration(row.id).then(() =>
                            queryClient.invalidateQueries({ queryKey: ["integrations"] })
                          )
                        }
                      >
                        Enable
                      </Button>
                    ) : (
                      <Button
                        size="sm"
                        variant="outline"
                        onClick={() =>
                          disableIntegration(row.id).then(() =>
                            queryClient.invalidateQueries({ queryKey: ["integrations"] })
                          )
                        }
                      >
                        Disable
                      </Button>
                    )}
                  </div>
                </li>
              ))}
            </ul>
          ) : (
            <EmptyState
              title="No providers configured"
              description="Add Manual, File import, or Mock for local workflows. Authorized external providers need credentials and an allowlisted host."
            />
          )}
        </CardContent>
      </Card>
    </div>
  );
}
