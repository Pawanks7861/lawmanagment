import { apiClient, ApiError } from "./client";
import { buildQueryString, DEFAULT_PAGE_SIZE, emptyPage, normalizePaginated } from "./query";
import { unwrapData } from "./response";
import type {
  CourtOrder,
  ListParams,
  MatterAssignment,
  PaginatedResponse,
} from "@/types/api";

export async function fetchMatterAssignments(
  matterId: number | string
): Promise<MatterAssignment[]> {
  const payload = await apiClient<MatterAssignment[] | { data: MatterAssignment[] }>(
    `/api/v1/matters/${matterId}/assignments`
  );
  return unwrapData(payload);
}

export async function createMatterAssignment(
  matterId: number | string,
  input: { user_id: number; role?: string | null }
): Promise<MatterAssignment> {
  const payload = await apiClient<MatterAssignment | { data: MatterAssignment }>(
    `/api/v1/matters/${matterId}/assignments`,
    { method: "POST", body: JSON.stringify(input) }
  );
  return unwrapData(payload);
}

export async function deleteMatterAssignment(
  matterId: number | string,
  assignmentId: number | string
): Promise<void> {
  await apiClient(`/api/v1/matters/${matterId}/assignments/${assignmentId}`, {
    method: "DELETE",
  });
}

export async function fetchCourtOrders(
  params: ListParams = {}
): Promise<PaginatedResponse<CourtOrder>> {
  const qs = buildQueryString({ per_page: DEFAULT_PAGE_SIZE, ...params });
  try {
    const data = await apiClient<PaginatedResponse<CourtOrder> | { data: CourtOrder[] } | CourtOrder[]>(
      `/api/v1/court-orders${qs}`
    );
    if (Array.isArray(data)) return normalizePaginated(data);
    if (data && typeof data === "object" && "data" in data) {
      const inner = (data as { data: CourtOrder[] | PaginatedResponse<CourtOrder> }).data;
      if (Array.isArray(inner)) {
        return {
          data: inner,
          meta: { current_page: 1, last_page: 1, per_page: inner.length, total: inner.length },
        };
      }
      return normalizePaginated(inner as PaginatedResponse<CourtOrder>);
    }
    return normalizePaginated(data as PaginatedResponse<CourtOrder>);
  } catch (error) {
    if (error instanceof ApiError && error.status === 404) return emptyPage<CourtOrder>();
    throw error;
  }
}

export async function createCourtOrder(form: FormData): Promise<CourtOrder> {
  const payload = await apiClient<CourtOrder | { data: CourtOrder }>("/api/v1/court-orders", {
    method: "POST",
    body: form,
  });
  return unwrapData(payload);
}
