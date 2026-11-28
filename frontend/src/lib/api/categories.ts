import { apiClient, ApiError } from "./client";
import { normalizePaginated } from "./query";
import type { MatterCategory, PaginatedResponse } from "@/types/api";

function isNotFound(error: unknown): boolean {
  return error instanceof ApiError && error.status === 404;
}

export async function fetchMatterCategories(): Promise<MatterCategory[]> {
  try {
    const data = await apiClient<
      PaginatedResponse<MatterCategory> | MatterCategory[]
    >("/api/v1/matter-categories");
    return normalizePaginated(data).data;
  } catch (error) {
    if (isNotFound(error)) return [];
    throw error;
  }
}