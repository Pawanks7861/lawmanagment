"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { useMemo, useState } from "react";
import { toast } from "sonner";
import {
  acceptSyncProposal,
  fetchCaseExternalLinks,
  fetchIntegrations,
  fetchSyncProposals,
  fetchSyncRuns,
  linkExternalCase,
  rejectSyncProposal,
  searchExternalCases,
  syncCourtCase,
  unlinkExternalCase,
  type CourtSyncProposal,
} from "@/lib/api/integrations";
import { ApiError } from "@/lib/api/client";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from "@/components/ui/select";
import { EmptyState } from "@/components/shared/EmptyState";
import { StatusBadge } from "@/components/shared/StatusBadge";

type Props = {
  caseId: number;
  caseNumber?: string | null;
  cnrNumber?: string | null;
};

export function CourtCaseUpdatesPanel({ caseId, caseNumber, cnrNumber }: Props) {
  const queryClient = useQueryClient();
  const [connectionId, setConnectionId] = useState<string>("");
  const [matches, setMatches] = useState<Array<Record<string, unknown>>>([]);
  const [requiresConfirmation, setRequiresConfirmation] = useState(false);

  const { data: integrations } = useQuery({
    queryKey: ["integrations"],
    queryFn: fetchIntegrations,
  });

  const { data: links } = useQuery({
    queryKey: ["case-links", caseId],
    queryFn: () => fetchCaseExternalLinks(caseId),
  });

  const { data: proposals } = useQuery({
    queryKey: ["case-proposals", caseId],
    queryFn: () => fetchSyncProposals(caseId),
  });

  const { data: runs } = useQuery({
    queryKey: ["case-sync-runs", caseId],
    queryFn: () => fetchSyncRuns(caseId),
  });

  const syncable = useMemo(
    () => (integrations ?? []).filter((i) => !["manual", "file_import"].includes(i.provider)),
    [integrations]
  );

  const pending = (proposals ?? []).filter((p) => p.status === "pending");

  const searchMutation = useMutation({
    mutationFn: () =>
      searchExternalCases(caseId, {
        integration_connection_id: Number(connectionId),
        case_number: caseNumber,
        cnr_number: cnrNumber,
      }),
    onSuccess: (res) => {
      setMatches(res.data ?? []);
      setRequiresConfirmation(Boolean(res.meta?.requires_confirmation));
      toast.success(`Found ${res.data?.length ?? 0} match(es)`);
    },
    onError: (err: Error) => toast.error(err.message),
  });

  const linkMutation = useMutation({
    mutationFn: (match: Record<string, unknown>) =>
      linkExternalCase(caseId, {
        integration_connection_id: Number(connectionId),
        external_id: match.external_id,
        case_number: match.case_number,
        cnr_number: match.cnr_number,
        court_name: match.court_name,
        match_confidence: match.match_confidence,
        match_rationale: match.match_rationale,
        is_test_data: match.is_test_data ?? true,
        confirmed: true,
      }),
    onSuccess: () => {
      toast.success("External case linked");
      setMatches([]);
      queryClient.invalidateQueries({ queryKey: ["case-links", caseId] });
    },
    onError: (err: Error) => toast.error(err instanceof ApiError ? err.message : err.message),
  });

  const syncMutation = useMutation({
    mutationFn: (linkId?: number) =>
      syncCourtCase(caseId, linkId ? { court_case_external_link_id: linkId } : {}),
    onSuccess: (res) => {
      toast.success(
        `Sync finished — ${(res.data.proposals ?? []).length} change(s) pending review. Nothing auto-applied.`
      );
      queryClient.invalidateQueries({ queryKey: ["case-proposals", caseId] });
      queryClient.invalidateQueries({ queryKey: ["case-sync-runs", caseId] });
      queryClient.invalidateQueries({ queryKey: ["case-links", caseId] });
    },
    onError: (err: Error) => toast.error(err instanceof ApiError ? err.message : err.message),
  });

  const reviewMutation = useMutation({
    mutationFn: ({ id, action }: { id: number; action: "accept" | "reject" }) =>
      action === "accept" ? acceptSyncProposal(caseId, id) : rejectSyncProposal(caseId, id),
    onSuccess: (_data, vars) => {
      toast.success(vars.action === "accept" ? "Change accepted" : "Change rejected");
      queryClient.invalidateQueries({ queryKey: ["case-proposals", caseId] });
      queryClient.invalidateQueries({ queryKey: ["court-case"] });
    },
    onError: (err: Error) => toast.error(err.message),
  });

  return (
    <div className="space-y-4">
      <Card>
        <CardHeader>
          <CardTitle className="text-base">Court data integration</CardTitle>
        </CardHeader>
        <CardContent className="space-y-4 text-sm">
          {(links ?? []).length ? (
            <ul className="space-y-2">
              {(links ?? []).map((link) => (
                <li
                  key={link.id}
                  className="flex flex-wrap items-center justify-between gap-2 rounded-md border border-border bg-warm-secondary/20 p-3"
                >
                  <div>
                    <p className="font-medium text-heading">
                      {link.provider_name ?? link.provider} · {link.external_id}
                    </p>
                    <p className="text-xs text-muted">
                      Last checked: {link.last_synced_at ?? "never"}
                      {link.is_test_data ? " · test data" : ""}
                    </p>
                  </div>
                  <div className="flex gap-2">
                    <Button
                      size="sm"
                      className="bg-antique-gold text-white hover:bg-hover-gold"
                      disabled={syncMutation.isPending}
                      onClick={() => syncMutation.mutate(link.id)}
                    >
                      Check Court Updates
                    </Button>
                    <Button
                      size="sm"
                      variant="outline"
                      onClick={() =>
                        unlinkExternalCase(caseId, link.id).then(() => {
                          toast.success("Unlinked");
                          queryClient.invalidateQueries({ queryKey: ["case-links", caseId] });
                        })
                      }
                    >
                      Unlink
                    </Button>
                  </div>
                </li>
              ))}
            </ul>
          ) : (
            <EmptyState
              title="No provider linked"
              description="Link a mock or authorized provider to compare external updates. Manual case management continues to work without a link."
            />
          )}

          <div className="grid gap-3 sm:grid-cols-2">
            <div className="space-y-2">
              <Label>Provider connection</Label>
              <Select value={connectionId} onValueChange={setConnectionId}>
                <SelectTrigger className="bg-card">
                  <SelectValue placeholder="Select connection" />
                </SelectTrigger>
                <SelectContent>
                  {syncable.map((c) => (
                    <SelectItem key={c.id} value={String(c.id)}>
                      {c.name} ({c.status})
                    </SelectItem>
                  ))}
                </SelectContent>
              </Select>
            </div>
            <div className="space-y-2">
              <Label>Prefilled identifiers</Label>
              <Input readOnly value={`${caseNumber ?? "—"} / ${cnrNumber ?? "—"}`} className="bg-card" />
            </div>
          </div>
          <div className="flex flex-wrap gap-2">
            <Button
              size="sm"
              variant="outline"
              disabled={!connectionId || searchMutation.isPending}
              onClick={() => searchMutation.mutate()}
            >
              Search provider
            </Button>
          </div>
          {requiresConfirmation ? (
            <p className="text-xs text-amber-800">
              Ambiguous matches require confirmation — titles alone never auto-link.
            </p>
          ) : null}
          {matches.length ? (
            <ul className="space-y-2">
              {matches.map((match) => (
                <li
                  key={String(match.external_id)}
                  className="flex flex-wrap items-center justify-between gap-2 rounded-md border border-border p-3"
                >
                  <div>
                    <p className="font-medium">
                      {String(match.case_number)} — {String(match.title)}
                    </p>
                    <p className="text-xs text-muted">
                      {String(match.court_name)} · confidence {String(match.match_confidence)} ·{" "}
                      {String(match.match_rationale)}
                      {match.is_test_data ? " · test data" : ""}
                    </p>
                  </div>
                  <Button size="sm" onClick={() => linkMutation.mutate(match)}>
                    Confirm link
                  </Button>
                </li>
              ))}
            </ul>
          ) : null}
        </CardContent>
      </Card>

      <Card>
        <CardHeader>
          <CardTitle className="text-base">Pending verification</CardTitle>
        </CardHeader>
        <CardContent>
          {pending.length ? (
            <div className="overflow-x-auto">
              <table className="w-full text-left text-sm">
                <thead className="text-muted">
                  <tr>
                    <th className="py-2 pr-3">Field</th>
                    <th className="py-2 pr-3">Existing</th>
                    <th className="py-2 pr-3">Provider</th>
                    <th className="py-2">Action</th>
                  </tr>
                </thead>
                <tbody>
                  {pending.map((row: CourtSyncProposal) => (
                    <tr key={row.id} className="border-t border-border">
                      <td className="py-2 pr-3">{row.field_key}</td>
                      <td className="py-2 pr-3">{row.existing_value || "—"}</td>
                      <td className="py-2 pr-3">{row.proposed_value || "—"}</td>
                      <td className="py-2">
                        <div className="flex gap-2">
                          <Button
                            size="sm"
                            onClick={() => reviewMutation.mutate({ id: row.id, action: "accept" })}
                          >
                            Accept
                          </Button>
                          <Button
                            size="sm"
                            variant="outline"
                            onClick={() => reviewMutation.mutate({ id: row.id, action: "reject" })}
                          >
                            Reject
                          </Button>
                        </div>
                        <p className="mt-1 text-[11px] text-muted">
                          {row.source_name} · {row.verification_status}
                        </p>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          ) : (
            <EmptyState title="No pending updates" description="Run Check Court Updates after linking a provider." />
          )}
        </CardContent>
      </Card>

      <Card>
        <CardHeader>
          <CardTitle className="text-base">Sync history</CardTitle>
        </CardHeader>
        <CardContent>
          {(runs ?? []).length ? (
            <ul className="space-y-2 text-sm">
              {(runs as Array<Record<string, unknown>>).map((run) => (
                <li key={String(run.id)} className="flex items-center justify-between gap-2 border-b border-border py-2">
                  <span>
                    #{String(run.id)} · {String(run.trigger)} ·{" "}
                    {run.finished_at ? String(run.finished_at) : "running"}
                  </span>
                  <StatusBadge status={String(run.status)} />
                </li>
              ))}
            </ul>
          ) : (
            <p className="text-sm text-muted">No sync runs yet.</p>
          )}
        </CardContent>
      </Card>
    </div>
  );
}
