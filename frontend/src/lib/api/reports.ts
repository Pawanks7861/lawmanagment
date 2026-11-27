import { apiClient, getApiBaseUrl, getCsrfTokenFromCookie } from "./client";
import { buildQueryString } from "./query";
import { unwrapData } from "./response";
import type { ListParams, ReportEnvelope } from "@/types/api";

export async function fetchReport<T>(key: string, params: ListParams = {}): Promise<ReportEnvelope<T>> {
  const qs = buildQueryString(params);
  const payload = await apiClient<{ data: ReportEnvelope<T> }>(`/api/v1/reports/${key}${qs}`);
  return unwrapData(payload);
}

export async function downloadReportCsv(exportPath: string, filename: string, params: ListParams = {}) {
  const qs = buildQueryString(params);
  const headers = new Headers({ Accept: "text/csv" });
  const csrf = getCsrfTokenFromCookie();
  if (csrf) headers.set("X-XSRF-TOKEN", csrf);
  const response = await fetch(`${getApiBaseUrl()}${exportPath}${qs}`, {
    credentials: "include",
    headers,
  });
  if (!response.ok) throw new Error("Export failed");
  const blob = await response.blob();
  const objectUrl = URL.createObjectURL(blob);
  const anchor = document.createElement("a");
  anchor.href = objectUrl;
  anchor.download = filename;
  anchor.click();
  URL.revokeObjectURL(objectUrl);
}