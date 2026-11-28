import { apiClient, ApiError } from "./client";
import {
  buildQueryString,
  DEFAULT_PAGE_SIZE,
  emptyPage,
  normalizePaginated,
} from "./query";
import type {
  Client,
  ClientInput,
  ListParams,
  PaginatedResponse,
} from "@/types/api";

export function isNotFound(error: unknown): boolean {
  return error instanceof ApiError && error.status === 404;
}

export async function fetchClients(
  params: ListParams = {}
): Promise<PaginatedResponse<Client>> {
  const qs = buildQueryString({
    per_page: DEFAULT_PAGE_SIZE,
    ...params,
  });
  try {
    const data = await apiClient<PaginatedResponse<Client> | Client[]>(
      `/api/v1/clients${qs}`
    );
    return normalizePaginated(data);
  } catch (error) {
    if (isNotFound(error)) return emptyPage<Client>();
    throw error;
  }
}

function unwrapData<T>(payload: T | { data: T }): T {
  if (payload && typeof payload === "object" && "data" in payload) {
    return (payload as { data: T }).data;
  }
  return payload as T;
}

export async function fetchClient(id: number | string): Promise<Client> {
  const payload = await apiClient<Client | { data: Client }>(
    `/api/v1/clients/${id}`
  );
  return unwrapData(payload);
}

export async function createClient(input: ClientInput): Promise<Client> {
  const payload = await apiClient<Client | { data: Client }>("/api/v1/clients", {
    method: "POST",
    body: JSON.stringify(input),
  });
  return unwrapData(payload);
}

export async function updateClient(
  id: number | string,
  input: Partial<ClientInput>
): Promise<Client> {
  const payload = await apiClient<Client | { data: Client }>(
    `/api/v1/clients/${id}`,
    {
      method: "PUT",
      body: JSON.stringify(input),
    }
  );
  return unwrapData(payload);
}

export async function deleteClient(id: number | string): Promise<void> {
  await apiClient<void>(`/api/v1/clients/${id}/archive`, { method: "POST" });
}