import { apiClient, ApiError } from "./client";
import { buildQueryString } from "./query";
import type { ConflictCheckPayload, ConflictCheckResult } from "@/types/api";

function resolveQuery(payload: ConflictCheckPayload): string {
  if (payload.q?.trim()) return payload.q.trim();
  if (payload.query?.trim()) return payload.query.trim();
  if (payload.name?.trim()) return payload.name.trim();
  if (payload.client_name?.trim()) return payload.client_name.trim();

  const parts = [
    ...(payload.party_names ?? []),
    payload.opposing_party,
  ].filter((value): value is string => Boolean(value?.trim()));

  return parts.join(" ").trim();
}

export async function runConflictCheck(
  payload: ConflictCheckPayload
): Promise<ConflictCheckResult> {
  const query = resolveQuery(payload);

  if (query.length < 2) {
    return {
      matches: [],
      message:
        "Enter at least two characters to search for possible conflicts. Absence of a match does not mean there is no legal conflict.",
    };
  }

  try {
    const response = await apiClient<{
      data: ConflictCheckResult["matches"];
      meta?: { disclaimer?: string; query?: string };
    }>(`/api/v1/conflict-check${buildQueryString({ q: query })}`);

    return {
      matches: response.data ?? [],
      message:
        response.meta?.disclaimer ??
        "Possible matches only. Absence of a match does not mean there is no legal conflict. An advocate must review and decide.",
    };
  } catch (error) {
    if (error instanceof ApiError && error.status === 404) {
      return { matches: [], message: "Conflict check API not available yet." };
    }
    throw error;
  }
}

export async function persistConflictCheck(input: {
  status: "potential_conflict" | "cleared" | "conflict_confirmed" | "resolved";
  reason: string;
  matter_id?: number;
  client_id?: number;
  search_query?: string;
}): Promise<{ id: number; status: string }> {
  const payload = await apiClient<{ data: { id: number; status: string } }>("/api/v1/conflict-checks", {
    method: "POST",
    body: JSON.stringify(input),
  });
  return payload.data;
}
