import { apiClient, ApiError } from "./client";
import { buildQueryString } from "./query";
import { unwrapData } from "./response";
import type { SearchResultItem } from "@/types/api";

export async function globalSearch(query: string): Promise<SearchResultItem[] | null> {
  if (!query.trim()) return [];
  try {
    const qs = buildQueryString({ q: query });
    const payload = await apiClient<SearchResultItem[] | { data: SearchResultItem[] }>(
      `/api/v1/search${qs}`
    );
    return unwrapData(payload);
  } catch (error) {
    if (error instanceof ApiError && (error.status === 404 || error.status === 501)) {
      return null;
    }
    throw error;
  }
}

export function fallbackSearchSuggestions(query: string): SearchResultItem[] {
  const q = query.trim();
  if (!q) return [];
  return [
    { type: "clients", id: 0, label: `Search clients for “${q}”`, href: `/clients?search=${encodeURIComponent(q)}` },
    { type: "matters", id: 0, label: `Search matters for “${q}”`, href: `/matters?search=${encodeURIComponent(q)}` },
    { type: "documents", id: 0, label: `Search documents for “${q}”`, href: `/documents?search=${encodeURIComponent(q)}` },
  ];
}