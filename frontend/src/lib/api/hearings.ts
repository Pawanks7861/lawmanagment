import { apiClient } from "./client";
import {
  buildQueryString,
  DEFAULT_PAGE_SIZE,
  emptyPage,
  normalizePaginated,
} from "./query";
import { isNotFound, unwrapData } from "./response";
import type {
  Hearing,
  HearingCompleteInput,
  HearingInput,
  ListParams,
  PaginatedResponse,
} from "@/types/api";

export { isNotFound as isHearingsNotFound };

export async function fetchHearings(
  params: ListParams = {}
): Promise<PaginatedResponse<Hearing>> {
  const qs = buildQueryString({
    per_page: DEFAULT_PAGE_SIZE,
    ...params,
  });
  try {
    const data = await apiClient<PaginatedResponse<Hearing> | Hearing[]>(
      `/api/v1/hearings${qs}`
    );
    return normalizePaginated(data);
  } catch (error) {
    if (isNotFound(error)) return emptyPage<Hearing>();
    throw error;
  }
}

export async function fetchHearing(id: number | string): Promise<Hearing | null> {
  try {
    const payload = await apiClient<Hearing | { data: Hearing }>(
      `/api/v1/hearings/${id}`
    );
    return unwrapData(payload);
  } catch (error) {
    if (isNotFound(error)) return null;
    throw error;
  }
}

export async function createHearing(input: HearingInput): Promise<Hearing> {
  const payload = await apiClient<Hearing | { data: Hearing }>(
    "/api/v1/hearings",
    {
      method: "POST",
      body: JSON.stringify(input),
    }
  );
  return unwrapData(payload);
}

export async function completeHearing(
  id: number | string,
  input: HearingCompleteInput
): Promise<Hearing> {
  const payload = await apiClient<Hearing | { data: Hearing }>(
    `/api/v1/hearings/${id}/complete`,
    {
      method: "POST",
      body: JSON.stringify(input),
    }
  );
  return unwrapData(payload);
}