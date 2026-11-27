import { apiClient, ApiError } from "./client";
import { unwrapData } from "./response";
import type { ChamberTeamMember, TeamInvitation } from "@/types/api";

export async function fetchTeamMembers(): Promise<ChamberTeamMember[] | null> {
  try {
    const payload = await apiClient<ChamberTeamMember[] | { data: ChamberTeamMember[] }>(
      "/api/v1/team/members"
    );
    return unwrapData(payload);
  } catch (error) {
    if (error instanceof ApiError && error.status === 404) return null;
    throw error;
  }
}

export async function fetchInvitations(): Promise<TeamInvitation[]> {
  try {
    const payload = await apiClient<
      TeamInvitation[] | { data: TeamInvitation[] | { data: TeamInvitation[] } }
    >("/api/v1/invitations");
    const raw = unwrapData(payload);
    if (Array.isArray(raw)) return raw;
    if (
      raw &&
      typeof raw === "object" &&
      "data" in raw &&
      Array.isArray((raw as { data: TeamInvitation[] }).data)
    ) {
      return (raw as { data: TeamInvitation[] }).data;
    }
    return [];
  } catch (error) {
    if (error instanceof ApiError && error.status === 404) return [];
    throw error;
  }
}

export async function createInvitation(body: {
  email: string;
  client_id: number;
  matter_ids: number[];
}): Promise<void> {
  await apiClient("/api/v1/invitations", {
    method: "POST",
    body: JSON.stringify(body),
  });
}