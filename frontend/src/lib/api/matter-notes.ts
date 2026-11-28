import { apiClient } from "./client";
import { isNotFound, unwrapData } from "./response";
import type { UserBrief } from "@/types/api";

export interface MatterNote {
  id: number;
  matter_id: number;
  user_id: number;
  body: string;
  is_pinned?: boolean;
  user?: UserBrief | null;
  created_at?: string;
}

export async function fetchMatterNotes(matterId: number | string): Promise<MatterNote[]> {
  try {
    const payload = await apiClient<MatterNote[] | { data: MatterNote[] }>(
      `/api/v1/matters/${matterId}/notes`
    );
    const raw = unwrapData(payload);
    return Array.isArray(raw) ? raw : [];
  } catch (error) {
    if (isNotFound(error)) return [];
    throw error;
  }
}

export async function createMatterNote(
  matterId: number | string,
  body: string
): Promise<MatterNote> {
  const payload = await apiClient<MatterNote | { data: MatterNote }>(
    `/api/v1/matters/${matterId}/notes`,
    {
      method: "POST",
      body: JSON.stringify({ body }),
    }
  );
  return unwrapData(payload);
}

export async function deleteMatterNote(
  matterId: number | string,
  noteId: number
): Promise<void> {
  await apiClient(`/api/v1/matters/${matterId}/notes/${noteId}`, { method: "DELETE" });
}