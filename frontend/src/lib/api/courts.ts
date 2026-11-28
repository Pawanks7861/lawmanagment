import { apiClient, ApiError } from "./client";
import {
  buildQueryString,
  DEFAULT_PAGE_SIZE,
  emptyPage,
  normalizePaginated,
} from "./query";
import type { Court, ListParams, PaginatedResponse } from "@/types/api";

function isNotFound(error: unknown): boolean {
  return error instanceof ApiError && error.status === 404;
}

export async function fetchCourts(
  params: ListParams = {}
): Promise<PaginatedResponse<Court>> {
  const qs = buildQueryString({
    per_page: DEFAULT_PAGE_SIZE,
    ...params,
  });
  try {
    const data = await apiClient<PaginatedResponse<Court> | Court[]>(
      `/api/v1/courts${qs}`
    );
    return normalizePaginated(data);
  } catch (error) {
    if (isNotFound(error)) return emptyPage<Court>();
    throw error;
  }
}