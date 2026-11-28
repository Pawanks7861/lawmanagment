import type { ListParams, PaginatedMeta, PaginatedResponse } from "@/types/api";

export const DEFAULT_PAGE_SIZE = 30;

export function buildQueryString(params: ListParams): string {
  const search = new URLSearchParams();
  Object.entries(params).forEach(([key, value]) => {
    if (value === undefined || value === "" || value === null) return;
    search.set(key, String(value));
  });
  const qs = search.toString();
  return qs ? `?${qs}` : "";
}

export function normalizePaginated<T>(
  payload: PaginatedResponse<T> | { data: T[] } | T[]
): PaginatedResponse<T> {
  if (Array.isArray(payload)) {
    return {
      data: payload,
      meta: {
        current_page: 1,
        last_page: 1,
        per_page: payload.length,
        total: payload.length,
      },
    };
  }
  if ("meta" in payload && payload.meta) {
    return payload as PaginatedResponse<T>;
  }
  const data = payload.data ?? [];
  return {
    data,
    meta: {
      current_page: 1,
      last_page: 1,
      per_page: data.length,
      total: data.length,
    },
  };
}

export function emptyPage<T>(perPage = DEFAULT_PAGE_SIZE): PaginatedResponse<T> {
  return {
    data: [],
    meta: {
      current_page: 1,
      last_page: 1,
      per_page: perPage,
      total: 0,
    },
  };
}

export function pageFromMeta(meta: PaginatedMeta) {
  return {
    pageIndex: Math.max(0, meta.current_page - 1),
    pageCount: meta.last_page,
    total: meta.total,
  };
}