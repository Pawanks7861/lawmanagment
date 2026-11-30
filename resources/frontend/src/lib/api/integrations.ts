import { apiClient } from "@/lib/api/client";

export type ProviderCapability = {
  key: string;
  label: string;
  type: string;
  capabilities: string[];
  is_live_court?: boolean;
  is_test_data?: boolean;
  requires_credentials?: boolean;
  pending_configuration?: boolean;
  notes?: string;
};

export type IntegrationConnection = {
  id: number;
  provider: string;
  provider_type?: string;
  name: string;
  status: string;
  last_tested_at?: string | null;
  last_synced_at?: string | null;
  last_error?: string | null;
  auto_sync_enabled?: boolean;
  sync_interval_minutes?: number | null;
  capabilities?: string[];
  is_live_court?: boolean;
  is_test_data?: boolean;
  credentials_configured?: boolean;
  settings?: Record<string, unknown>;
};

export type CourtExternalLink = {
  id: number;
  court_case_id: number;
  integration_connection_id: number;
  provider?: string;
  provider_name?: string;
  external_id: string;
  external_case_number?: string | null;
  cnr_number?: string | null;
  court_name?: string | null;
  match_confidence?: string | null;
  last_synced_at?: string | null;
  source_updated_at?: string | null;
  is_test_data?: boolean;
};

export type CourtSyncProposal = {
  id: number;
  field_key: string;
  category: string;
  existing_value?: string | null;
  proposed_value?: string | null;
  status: string;
  verification_status?: string;
  source_name?: string | null;
  retrieved_at?: string | null;
  source_record_at?: string | null;
};

export async function fetchIntegrationCatalog() {
  const res = await apiClient<{ data: ProviderCapability[] }>("/api/v1/integrations/catalog");
  return res.data;
}

export async function fetchIntegrations() {
  const res = await apiClient<{ data: IntegrationConnection[] }>("/api/v1/integrations");
  return res.data;
}

export async function createIntegration(payload: {
  provider: string;
  name?: string;
  settings?: Record<string, unknown>;
  credentials?: Record<string, string>;
  auto_sync_enabled?: boolean;
}) {
  const res = await apiClient<{ data: IntegrationConnection }>("/api/v1/integrations", {
    method: "POST",
    body: JSON.stringify(payload),
  });
  return res.data;
}

export async function testIntegration(id: number) {
  const res = await apiClient<{ data: IntegrationConnection; meta?: { connected?: boolean; message?: string } }>(
    `/api/v1/integrations/${id}/test`,
    { method: "POST", body: JSON.stringify({}) }
  );
  return res;
}

export async function disableIntegration(id: number) {
  const res = await apiClient<{ data: IntegrationConnection }>(`/api/v1/integrations/${id}/disable`, {
    method: "POST",
    body: JSON.stringify({}),
  });
  return res.data;
}

export async function enableIntegration(id: number) {
  const res = await apiClient<{ data: IntegrationConnection }>(`/api/v1/integrations/${id}/enable`, {
    method: "POST",
    body: JSON.stringify({}),
  });
  return res.data;
}

export async function fetchIntegrationLogs(id: number) {
  const res = await apiClient<{ data: unknown[] }>(`/api/v1/integrations/${id}/logs`);
  return res.data;
}

export async function fetchCaseExternalLinks(caseId: number | string) {
  const res = await apiClient<{ data: CourtExternalLink[] }>(`/api/v1/court-cases/${caseId}/external-links`);
  return res.data;
}

export async function searchExternalCases(
  caseId: number | string,
  payload: Record<string, unknown>
) {
  return apiClient<{ data: Array<Record<string, unknown>>; meta: { requires_confirmation: boolean } }>(
    `/api/v1/court-cases/${caseId}/external-search`,
    { method: "POST", body: JSON.stringify(payload) }
  );
}

export async function linkExternalCase(caseId: number | string, payload: Record<string, unknown>) {
  const res = await apiClient<{ data: CourtExternalLink }>(`/api/v1/court-cases/${caseId}/external-links`, {
    method: "POST",
    body: JSON.stringify(payload),
  });
  return res.data;
}

export async function unlinkExternalCase(caseId: number | string, linkId: number) {
  await apiClient(`/api/v1/court-cases/${caseId}/external-links/${linkId}`, { method: "DELETE" });
}

export async function syncCourtCase(caseId: number | string, payload: Record<string, unknown> = {}) {
  return apiClient<{
    data: { run: unknown; proposals: CourtSyncProposal[]; payload: Record<string, unknown> | null };
    meta: { applied: boolean; note?: string };
  }>(`/api/v1/court-cases/${caseId}/sync`, {
    method: "POST",
    body: JSON.stringify(payload),
  });
}

export async function fetchSyncProposals(caseId: number | string, status?: string) {
  const qs = status ? `?status=${encodeURIComponent(status)}` : "";
  const res = await apiClient<{ data: CourtSyncProposal[] }>(
    `/api/v1/court-cases/${caseId}/sync-proposals${qs}`
  );
  return res.data;
}

export async function acceptSyncProposal(caseId: number | string, proposalId: number, note?: string) {
  const res = await apiClient<{ data: CourtSyncProposal }>(
    `/api/v1/court-cases/${caseId}/sync-proposals/${proposalId}/accept`,
    { method: "POST", body: JSON.stringify({ verification_note: note ?? null }) }
  );
  return res.data;
}

export async function rejectSyncProposal(caseId: number | string, proposalId: number, note?: string) {
  const res = await apiClient<{ data: CourtSyncProposal }>(
    `/api/v1/court-cases/${caseId}/sync-proposals/${proposalId}/reject`,
    { method: "POST", body: JSON.stringify({ verification_note: note ?? null }) }
  );
  return res.data;
}

export async function fetchSyncRuns(caseId: number | string) {
  const res = await apiClient<{ data: unknown[] }>(`/api/v1/court-cases/${caseId}/sync-runs`);
  return res.data;
}

export async function fetchCourtUpdatesAttention() {
  return apiClient<{
    data: {
      pending_reviews: unknown[];
      failed_syncs: unknown[];
      new_orders_pending: number;
      pending_count: number;
    };
  }>("/api/v1/dashboard/court-updates");
}
