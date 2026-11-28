import { apiClient, ApiError } from "./client";
import { authorizedBlobFetch, triggerBrowserDownload } from "./blob";
import {
  buildQueryString,
  DEFAULT_PAGE_SIZE,
  emptyPage,
  normalizePaginated,
} from "./query";
import { unwrapData } from "./response";
import type {
  DocumentRecord,
  DocumentShare,
  DocumentTemplate,
  DocumentVersion,
  GeneratedDocumentDraft,
  ListParams,
  PaginatedResponse,
  TemplatePreviewResult,
} from "@/types/api";

function isNotFound(error: unknown): boolean {
  return error instanceof ApiError && error.status === 404;
}

export async function fetchDocuments(
  params: ListParams = {}
): Promise<PaginatedResponse<DocumentRecord>> {
  const qs = buildQueryString({ per_page: DEFAULT_PAGE_SIZE, ...params });
  try {
    const data = await apiClient<PaginatedResponse<DocumentRecord> | DocumentRecord[]>(
      `/api/v1/documents${qs}`
    );
    return normalizePaginated(data);
  } catch (error) {
    if (isNotFound(error)) return emptyPage<DocumentRecord>();
    throw error;
  }
}

export async function fetchDocument(
  id: number | string
): Promise<{ document: DocumentRecord; versions: DocumentVersion[] }> {
  const payload = await apiClient<{
    data: DocumentRecord;
    versions?: DocumentVersion[];
  }>(`/api/v1/documents/${id}`);
  return {
    document: unwrapData({ data: payload.data }),
    versions: payload.versions ?? [],
  };
}

export async function uploadDocument(form: FormData): Promise<DocumentRecord> {
  const payload = await apiClient<DocumentRecord | { data: DocumentRecord }>("/api/v1/documents", {
    method: "POST",
    body: form,
  });
  return unwrapData(payload);
}

export async function fetchDocumentShares(documentId: number | string): Promise<DocumentShare[]> {
  const payload = await apiClient<DocumentShare[] | { data: DocumentShare[] }>(
    `/api/v1/documents/${documentId}/shares`
  );
  return unwrapData(payload);
}

export async function rescanDocument(documentId: number | string): Promise<DocumentRecord> {
  const payload = await apiClient<DocumentRecord | { data: DocumentRecord }>(
    `/api/v1/documents/${documentId}/rescan`,
    { method: "POST" }
  );
  return unwrapData(payload);
}

export function isDocumentDownloadAllowed(
  scanStatus: string | undefined | null,
  options?: { canManageQuarantine?: boolean }
): boolean {
  const status = scanStatus?.toLowerCase() ?? "";
  if (status === "infected") return false;
  if (status === "clean" || status === "skipped") return true;
  if (options?.canManageQuarantine && status === "scan_failed") return true;
  return false;
}

export function downloadBlockedMessage(scanStatus: string | undefined | null): string {
  const status = scanStatus?.toLowerCase() ?? "";
  if (status === "infected") return "This file is quarantined (malware detected) and cannot be downloaded.";
  if (status === "pending" || status === "scanning") {
    return "Download is unavailable until the malware scan completes.";
  }
  if (status === "scan_failed") return "Scan failed. Request a rescan or contact an administrator.";
  return "Download is unavailable until the file is marked clean.";
}

export async function downloadDocumentFile(
  documentId: number | string,
  filename: string,
  versionId?: number
) {
  const path = versionId
    ? `/api/v1/document-versions/${versionId}/download`
    : `/api/v1/documents/${documentId}/download`;
  const blob = await authorizedBlobFetch(path);
  triggerBrowserDownload(blob, filename);
}

export async function fetchDocumentTemplates(): Promise<DocumentTemplate[]> {
  const payload = await apiClient<
    PaginatedResponse<DocumentTemplate> | DocumentTemplate[] | { data: DocumentTemplate[] }
  >("/api/v1/document-templates");
  if (Array.isArray(payload)) return payload;
  if ("data" in payload && Array.isArray(payload.data)) return payload.data;
  return normalizePaginated(payload as PaginatedResponse<DocumentTemplate>).data;
}

export async function fetchDocumentTemplate(id: number | string): Promise<DocumentTemplate> {
  const payload = await apiClient<DocumentTemplate | { data: DocumentTemplate }>(
    `/api/v1/document-templates/${id}`
  );
  return unwrapData(payload);
}

export async function previewDocumentTemplate(
  templateId: number | string,
  body: {
    matter_id: number;
    court_case_id?: number | null;
    overrides?: Record<string, string>;
  }
): Promise<TemplatePreviewResult> {
  const payload = await apiClient<{ data: TemplatePreviewResult }>(
    `/api/v1/document-templates/${templateId}/preview`,
    { method: "POST", body: JSON.stringify(body) }
  );
  return unwrapData(payload);
}

export async function generateDocumentDraft(
  templateId: number | string,
  body: {
    matter_id: number;
    court_case_id?: number | null;
    title?: string;
    overrides?: Record<string, string>;
    idempotency_key?: string;
  }
): Promise<GeneratedDocumentDraft> {
  const payload = await apiClient<GeneratedDocumentDraft | { data: GeneratedDocumentDraft }>(
    `/api/v1/document-templates/${templateId}/generate`,
    { method: "POST", body: JSON.stringify(body) }
  );
  return unwrapData(payload);
}

export async function fetchGeneratedDocuments(
  params: ListParams = {}
): Promise<PaginatedResponse<GeneratedDocumentDraft>> {
  const qs = buildQueryString({ per_page: DEFAULT_PAGE_SIZE, ...params });
  try {
    const data = await apiClient<
      PaginatedResponse<GeneratedDocumentDraft> | GeneratedDocumentDraft[]
    >(`/api/v1/generated-documents${qs}`);
    return normalizePaginated(data);
  } catch (error) {
    if (isNotFound(error)) return emptyPage<GeneratedDocumentDraft>();
    throw error;
  }
}

export async function fetchGeneratedDocument(
  id: number | string
): Promise<GeneratedDocumentDraft> {
  const payload = await apiClient<GeneratedDocumentDraft | { data: GeneratedDocumentDraft }>(
    `/api/v1/generated-documents/${id}`
  );
  return unwrapData(payload);
}

export async function updateGeneratedDocument(
  id: number | string,
  input: { title?: string; body?: string; status?: string }
): Promise<GeneratedDocumentDraft> {
  const payload = await apiClient<GeneratedDocumentDraft | { data: GeneratedDocumentDraft }>(
    `/api/v1/generated-documents/${id}`,
    { method: "PATCH", body: JSON.stringify(input) }
  );
  return unwrapData(payload);
}