import { apiClient } from "@/lib/api/client";
import type { Hearing } from "@/types/api";

export type PrepProgress = {
  required_total: number;
  required_completed: number;
  optional_pending: number;
  overdue_tasks: number;
  percent: number;
  can_confirm_ready: boolean;
  note?: string;
};

export type PrepItem = {
  id: number;
  title: string;
  description?: string | null;
  is_required: boolean;
  status: string;
  assigned_to?: number | null;
  due_date?: string | null;
  notes?: string | null;
  task_id?: number | null;
  completed_at?: string | null;
};

export type MyLegalDayPayload = {
  greeting: { name: string; date: string; timezone: string; message: string };
  cards: Record<string, number>;
  todays_schedule: Hearing[];
  tomorrow_preparation: Hearing[];
  pending_tasks: unknown[];
  pending_deadlines: unknown[];
  documents_pending_review: unknown[];
  court_updates: unknown[];
  filters_applied: Record<string, unknown>;
  meta?: { court_updates_note?: string };
};

export async function fetchMyLegalDay(params: Record<string, string | number | boolean | undefined> = {}) {
  const qs = new URLSearchParams();
  Object.entries(params).forEach(([k, v]) => {
    if (v !== undefined && v !== null && v !== "") qs.set(k, String(v));
  });
  const suffix = qs.toString() ? `?${qs}` : "";
  const res = await apiClient<{ data: MyLegalDayPayload }>(`/api/v1/my-legal-day${suffix}`);
  return res.data;
}

export async function fetchHearingPreparation(hearingId: number | string) {
  return apiClient<{
    data: {
      hearing: Hearing;
      progress: PrepProgress;
      preparation_items: PrepItem[];
      linked_documents: unknown[];
      orders: unknown[];
      tasks: unknown[];
      court_updates_pending: unknown[];
      previous_hearing: unknown;
      meta?: Record<string, string>;
    };
  }>(`/api/v1/hearings/${hearingId}/preparation`);
}

export async function instantiatePreparation(hearingId: number | string, templateId?: number) {
  return apiClient(`/api/v1/hearings/${hearingId}/preparation/instantiate`, {
    method: "POST",
    body: JSON.stringify({ template_id: templateId ?? null }),
  });
}

export async function updatePrepItem(
  hearingId: number | string,
  itemId: number,
  payload: Record<string, unknown>
) {
  return apiClient(`/api/v1/hearings/${hearingId}/preparation/items/${itemId}`, {
    method: "PATCH",
    body: JSON.stringify(payload),
  });
}

export async function addPrepItem(hearingId: number | string, payload: Record<string, unknown>) {
  return apiClient(`/api/v1/hearings/${hearingId}/preparation/items`, {
    method: "POST",
    body: JSON.stringify(payload),
  });
}

export async function confirmHearingReady(hearingId: number | string, reason?: string) {
  return apiClient(`/api/v1/hearings/${hearingId}/preparation/confirm-ready`, {
    method: "POST",
    body: JSON.stringify({ reason: reason ?? null }),
  });
}

export async function reopenHearingPreparation(hearingId: number | string, reason?: string) {
  return apiClient(`/api/v1/hearings/${hearingId}/preparation/reopen`, {
    method: "POST",
    body: JSON.stringify({ reason: reason ?? null }),
  });
}

export async function updateHearingBrief(hearingId: number | string, caseBrief: string) {
  return apiClient(`/api/v1/hearings/${hearingId}/preparation/brief`, {
    method: "PATCH",
    body: JSON.stringify({ case_brief: caseBrief }),
  });
}

export async function draftHearingClientUpdate(hearingId: number | string, payload: Record<string, unknown> = {}) {
  return apiClient(`/api/v1/hearings/${hearingId}/preparation/client-update-draft`, {
    method: "POST",
    body: JSON.stringify(payload),
  });
}

export async function updateHearing(hearingId: number | string, payload: Record<string, unknown>) {
  return apiClient<{ data: Hearing }>(`/api/v1/hearings/${hearingId}`, {
    method: "PATCH",
    body: JSON.stringify(payload),
  });
}

export async function linkPrepDocument(hearingId: number | string, documentId: number, label?: string) {
  return apiClient(`/api/v1/hearings/${hearingId}/preparation/documents`, {
    method: "POST",
    body: JSON.stringify({ document_id: documentId, label: label ?? null }),
  });
}
