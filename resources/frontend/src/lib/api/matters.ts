import { apiClient, ApiError } from "./client";
import {
  buildQueryString,
  DEFAULT_PAGE_SIZE,
  emptyPage,
  normalizePaginated,
} from "./query";
import type {
  CourtCase,
  CourtCaseInput,
  ListParams,
  Matter,
  MatterInput,
  PaginatedResponse,
} from "@/types/api";

function isNotFound(error: unknown): boolean {
  return error instanceof ApiError && error.status === 404;
}

export async function fetchMatters(
  params: ListParams = {}
): Promise<PaginatedResponse<Matter>> {
  const qs = buildQueryString({
    per_page: DEFAULT_PAGE_SIZE,
    ...params,
  });
  try {
    const data = await apiClient<PaginatedResponse<Matter> | Matter[]>(
      `/api/v1/matters${qs}`
    );
    return normalizePaginated(data);
  } catch (error) {
    if (isNotFound(error)) return emptyPage<Matter>();
    throw error;
  }
}

function unwrapData<T>(payload: T | { data: T }): T {
  if (payload && typeof payload === "object" && "data" in payload) {
    return (payload as { data: T }).data;
  }
  return payload as T;
}

export async function fetchMatter(id: number | string): Promise<Matter> {
  const payload = await apiClient<Matter | { data: Matter }>(
    `/api/v1/matters/${id}`
  );
  return unwrapData(payload);
}

export async function createMatter(input: MatterInput): Promise<Matter> {
  const payload = await apiClient<Matter | { data: Matter }>("/api/v1/matters", {
    method: "POST",
    body: JSON.stringify(input),
  });
  return unwrapData(payload);
}

export async function updateMatter(
  id: number | string,
  input: Partial<MatterInput>
): Promise<Matter> {
  const payload = await apiClient<Matter | { data: Matter }>(
    `/api/v1/matters/${id}`,
    {
      method: "PUT",
      body: JSON.stringify(input),
    }
  );
  return unwrapData(payload);
}

export async function fetchCourtCases(
  params: ListParams = {}
): Promise<PaginatedResponse<CourtCase>> {
  const qs = buildQueryString({
    per_page: DEFAULT_PAGE_SIZE,
    ...params,
  });
  try {
    const data = await apiClient<PaginatedResponse<CourtCase> | CourtCase[]>(
      `/api/v1/court-cases${qs}`
    );
    return normalizePaginated(data);
  } catch (error) {
    if (isNotFound(error)) return emptyPage<CourtCase>();
    throw error;
  }
}

export async function fetchMatterCourtCases(
  matterId: number | string,
  params: ListParams = {}
): Promise<PaginatedResponse<CourtCase>> {
  return fetchCourtCases({ matter_id: matterId, ...params });
}

export async function createMatterCourtCase(
  matterId: number | string,
  input: CourtCaseInput
): Promise<CourtCase> {
  const payload = await apiClient<CourtCase | { data: CourtCase }>(
    "/api/v1/court-cases",
    {
      method: "POST",
      body: JSON.stringify({ ...input, matter_id: Number(matterId) }),
    }
  );
  return unwrapData(payload);
}

export async function fetchCourtCase(
  _matterId: number | string,
  caseId: number | string
): Promise<CourtCase> {
  const payload = await apiClient<CourtCase | { data: CourtCase }>(
    `/api/v1/court-cases/${caseId}`
  );
  return unwrapData(payload);
}

export async function updateCourtCase(
  caseId: number | string,
  input: Partial<CourtCaseInput>
): Promise<CourtCase> {
  const payload = await apiClient<CourtCase | { data: CourtCase }>(
    `/api/v1/court-cases/${caseId}`,
    { method: "PUT", body: JSON.stringify(input) }
  );
  return unwrapData(payload);
}

export async function createCourtCase(input: CourtCaseInput): Promise<CourtCase> {
  const payload = await apiClient<CourtCase | { data: CourtCase }>("/api/v1/court-cases", {
    method: "POST",
    body: JSON.stringify(input),
  });
  return unwrapData(payload);
}

export type CourtCaseParty = {
  id: number;
  court_case_id: number;
  party_id: number | null;
  party_name: string | null;
  side: string | null;
  advocate_name?: string | null;
  notes?: string | null;
  party?: { id: number; name: string; party_type?: string | null; mobile?: string | null } | null;
};

export async function fetchCourtCaseParties(
  caseId: number | string
): Promise<CourtCaseParty[]> {
  const payload = await apiClient<CourtCaseParty[] | { data: CourtCaseParty[] }>(
    `/api/v1/court-cases/${caseId}/parties`
  );
  return unwrapData(payload);
}

export async function createCourtCaseParty(
  caseId: number | string,
  input: {
    party_name?: string;
    side?: string;
    party_type?: string;
    advocate_name?: string;
    mobile?: string;
    email?: string;
    notes?: string;
  }
): Promise<CourtCaseParty> {
  const payload = await apiClient<CourtCaseParty | { data: CourtCaseParty }>(
    `/api/v1/court-cases/${caseId}/parties`,
    { method: "POST", body: JSON.stringify(input) }
  );
  return unwrapData(payload);
}

export async function deleteCourtCaseParty(
  caseId: number | string,
  partyRowId: number | string
): Promise<void> {
  await apiClient(`/api/v1/court-cases/${caseId}/parties/${partyRowId}`, {
    method: "DELETE",
  });
}