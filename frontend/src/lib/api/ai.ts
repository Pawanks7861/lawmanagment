import { apiClient } from "@/lib/api/client";

export type AiSettings = {
  enabled: boolean;
  provider: string;
  model?: string | null;
  features?: Record<string, boolean>;
  monthly_request_limit?: number | null;
  per_user_monthly_limit?: number | null;
  max_input_chars?: number;
  max_output_chars?: number;
  data_processing_acknowledged?: boolean;
  has_api_key?: boolean;
  base_url?: string | null;
};

export type AiConversation = {
  id: number;
  title: string;
  matter_id?: number | null;
  matter?: { id: number; title?: string; matter_number?: string } | null;
  messages?: AiMessage[];
  updated_at?: string;
};

export type AiMessage = {
  id: number;
  role: string;
  content: string;
  sources?: Array<Record<string, unknown>>;
  metadata?: Record<string, unknown>;
};

export type AiGeneration = {
  id: number;
  feature: string;
  status: string;
  output_text?: string | null;
  output_structured?: Record<string, unknown> | null;
  sources?: Array<Record<string, unknown>>;
  provider?: string | null;
  error_message?: string | null;
};

export async function fetchAiSettings() {
  const res = await apiClient<{ data: AiSettings }>("/api/v1/ai/settings");
  return res.data;
}

export async function updateAiSettings(payload: Record<string, unknown>) {
  const res = await apiClient<{ data: AiSettings }>("/api/v1/ai/settings", {
    method: "PATCH",
    body: JSON.stringify(payload),
  });
  return res.data;
}

export async function testAiConnection() {
  return apiClient<{ data: { connected: boolean; message: string; provider?: string } }>(
    "/api/v1/ai/settings/test",
    { method: "POST", body: "{}" }
  );
}

export async function fetchAiUsage() {
  const res = await apiClient<{ data: Record<string, unknown> }>("/api/v1/ai/usage");
  return res.data;
}

export async function fetchAiConversations(params: Record<string, string | number | undefined> = {}) {
  const qs = new URLSearchParams();
  Object.entries(params).forEach(([k, v]) => {
    if (v !== undefined && v !== "") qs.set(k, String(v));
  });
  const suffix = qs.toString() ? `?${qs}` : "";
  const res = await apiClient<{ data: AiConversation[] }>(`/api/v1/ai/conversations${suffix}`);
  return res.data;
}

export async function createAiConversation(payload: Record<string, unknown> = {}) {
  const res = await apiClient<{ data: AiConversation }>("/api/v1/ai/conversations", {
    method: "POST",
    body: JSON.stringify(payload),
  });
  return res.data;
}

export async function fetchAiConversation(id: number | string) {
  const res = await apiClient<{ data: AiConversation }>(`/api/v1/ai/conversations/${id}`);
  return res.data;
}

export async function askAiConversation(id: number | string, payload: Record<string, unknown>) {
  const res = await apiClient<{ data: AiConversation }>(`/api/v1/ai/conversations/${id}/ask`, {
    method: "POST",
    body: JSON.stringify(payload),
  });
  return res.data;
}

export async function summarizeCourtOrder(orderId: number | string, payload: Record<string, unknown> = {}) {
  const res = await apiClient<{ data: AiGeneration; meta?: Record<string, unknown> }>(
    `/api/v1/ai/court-orders/${orderId}/summarize`,
    { method: "POST", body: JSON.stringify(payload) }
  );
  return res;
}

export async function analyzeDocument(documentId: number | string, payload: Record<string, unknown> = {}) {
  const res = await apiClient<{ data: AiGeneration }>(`/api/v1/ai/documents/${documentId}/analyze`, {
    method: "POST",
    body: JSON.stringify(payload),
  });
  return res.data;
}

export async function createAiDraft(payload: Record<string, unknown>) {
  return apiClient<{ data: { generation: AiGeneration; draft: unknown }; meta?: Record<string, unknown> }>(
    "/api/v1/ai/drafts",
    { method: "POST", body: JSON.stringify(payload) }
  );
}

export async function runAiResearch(payload: Record<string, unknown>) {
  return apiClient<{ data: AiGeneration; meta?: Record<string, unknown> }>("/api/v1/ai/research", {
    method: "POST",
    body: JSON.stringify(payload),
  });
}

export async function fetchResearchSources() {
  const res = await apiClient<{ data: Array<Record<string, unknown>> }>("/api/v1/ai/research/sources");
  return res.data;
}

export async function createResearchSource(payload: Record<string, unknown>) {
  const res = await apiClient<{ data: Record<string, unknown> }>("/api/v1/ai/research/sources", {
    method: "POST",
    body: JSON.stringify(payload),
  });
  return res.data;
}

export async function aiHearingBrief(hearingId: number | string) {
  const res = await apiClient<{ data: AiGeneration }>(`/api/v1/ai/hearings/${hearingId}/brief`, {
    method: "POST",
    body: "{}",
  });
  return res.data;
}

export async function confirmAiHearingTask(hearingId: number | string, payload: Record<string, unknown>) {
  return apiClient(`/api/v1/ai/hearings/${hearingId}/confirm-task`, {
    method: "POST",
    body: JSON.stringify({ ...payload, confirm: true }),
  });
}
