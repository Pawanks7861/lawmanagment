import { apiClient } from "./client";
import {
  buildQueryString,
  DEFAULT_PAGE_SIZE,
  emptyPage,
  normalizePaginated,
} from "./query";
import { isNotFound, unwrapData } from "./response";
import type {
  LegalDeadline,
  LegalDeadlineInput,
  ListParams,
  PaginatedResponse,
} from "@/types/api";

export { isNotFound as isDeadlinesNotFound };

export async function fetchLegalDeadlines(
  params: ListParams = {}
): Promise<PaginatedResponse<LegalDeadline>> {
  const qs = buildQueryString({
    per_page: DEFAULT_PAGE_SIZE,
    ...params,
  });
  try {
    const data = await apiClient<
      PaginatedResponse<LegalDeadline> | LegalDeadline[]
    >(`/api/v1/legal-deadlines${qs}`);
    return normalizePaginated(data);
  } catch (error) {
    if (isNotFound(error)) return emptyPage<LegalDeadline>();
    throw error;
  }
}

export async function createLegalDeadline(
  input: LegalDeadlineInput
): Promise<LegalDeadline> {
  const payload = await apiClient<LegalDeadline | { data: LegalDeadline }>(
    "/api/v1/legal-deadlines",
    {
      method: "POST",
      body: JSON.stringify(input),
    }
  );
  return unwrapData(payload);
}