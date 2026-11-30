import { apiClient, ApiError } from "./client";
import { buildQueryString, DEFAULT_PAGE_SIZE, emptyPage, normalizePaginated } from "./query";
import { unwrapData } from "./response";
import type { DocumentRecord, Hearing, Invoice, ListParams, Matter, PaginatedResponse } from "@/types/api";

function isNotFound(error: unknown): boolean {
  return error instanceof ApiError && error.status === 404;
}

export interface PortalDashboard {
  matters_count: number;
  shared_documents_count: number;
  upcoming_hearings_count: number;
  updates_count: number;
}

export async function fetchPortalDashboard(): Promise<PortalDashboard> {
  const payload = await apiClient<PortalDashboard | { data: PortalDashboard }>("/api/v1/portal/dashboard");
  return unwrapData(payload);
}

export async function fetchPortalMatters(params: ListParams = {}): Promise<PaginatedResponse<Matter>> {
  const qs = buildQueryString({ per_page: DEFAULT_PAGE_SIZE, ...params });
  try {
    const data = await apiClient<PaginatedResponse<Matter> | Matter[]>(`/api/v1/portal/matters${qs}`);
    return normalizePaginated(data);
  } catch (error) {
    if (isNotFound(error)) return emptyPage<Matter>();
    throw error;
  }
}

export async function fetchPortalHearings(params: ListParams = {}): Promise<PaginatedResponse<Hearing>> {
  const qs = buildQueryString({ per_page: DEFAULT_PAGE_SIZE, ...params });
  try {
    const data = await apiClient<PaginatedResponse<Hearing> | Hearing[]>(`/api/v1/portal/hearings${qs}`);
    return normalizePaginated(data);
  } catch (error) {
    if (isNotFound(error)) return emptyPage<Hearing>();
    throw error;
  }
}

export async function fetchPortalDocuments(params: ListParams = {}): Promise<PaginatedResponse<DocumentRecord>> {
  const qs = buildQueryString({ per_page: DEFAULT_PAGE_SIZE, ...params });
  try {
    const data = await apiClient<PaginatedResponse<DocumentRecord> | DocumentRecord[]>(
      `/api/v1/portal/documents${qs}`
    );
    return normalizePaginated(data);
  } catch (error) {
    if (isNotFound(error)) return emptyPage<DocumentRecord>();
    throw error;
  }
}

export async function fetchPortalInvoices(params: ListParams = {}): Promise<PaginatedResponse<Invoice>> {
  const qs = buildQueryString({ per_page: DEFAULT_PAGE_SIZE, ...params });
  try {
    const data = await apiClient<PaginatedResponse<Invoice> | Invoice[]>(`/api/v1/portal/invoices${qs}`);
    return normalizePaginated(data);
  } catch (error) {
    if (isNotFound(error)) return emptyPage<Invoice>();
    throw error;
  }
}

export interface PortalMessage {
  id: number;
  subject?: string | null;
  body: string;
  created_at: string;
}

export async function fetchPortalMessages(): Promise<PortalMessage[]> {
  const payload = await apiClient<PortalMessage[] | { data: PortalMessage[] } | PaginatedResponse<PortalMessage>>(
    "/api/v1/portal/messages"
  );
  if (Array.isArray(payload)) return payload;
  if ("data" in payload && Array.isArray(payload.data)) return payload.data;
  return normalizePaginated(payload).data;
}

export async function fetchPortalProfile(): Promise<Record<string, unknown>> {
  const payload = await apiClient<Record<string, unknown> | { data: Record<string, unknown> }>(
    "/api/v1/portal/profile"
  );
  return unwrapData(payload);
}