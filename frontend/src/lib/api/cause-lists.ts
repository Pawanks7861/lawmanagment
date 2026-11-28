import { apiClient } from "./client";
import {
  buildQueryString,
  DEFAULT_PAGE_SIZE,
  emptyPage,
  normalizePaginated,
} from "./query";
import { isNotFound, unwrapData } from "./response";
import type {
  CauseListEntry,
  CauseListInput,
  ListParams,
  PaginatedResponse,
} from "@/types/api";

export { isNotFound as isCauseListsNotFound };

export async function fetchCauseLists(
  params: ListParams = {}
): Promise<PaginatedResponse<CauseListEntry>> {
  const qs = buildQueryString({
    per_page: DEFAULT_PAGE_SIZE,
    ...params,
  });
  try {
    const data = await apiClient<
      PaginatedResponse<CauseListEntry> | CauseListEntry[]
    >(`/api/v1/cause-lists${qs}`);
    return normalizePaginated(data);
  } catch (error) {
    if (isNotFound(error)) return emptyPage<CauseListEntry>();
    throw error;
  }
}

export async function createCauseList(
  input: CauseListInput
): Promise<CauseListEntry> {
  const payload = await apiClient<CauseListEntry | { data: CauseListEntry }>(
    "/api/v1/cause-lists",
    {
      method: "POST",
      body: JSON.stringify({ ...input, source: input.source ?? "manual" }),
    }
  );
  return unwrapData(payload);
}

export type CauseListImportPreview = {
  mapped_preview?: Record<string, string>[];
  preview?: {
    row: number;
    mapped: Record<string, string>;
    duplicate?: boolean;
    match_status?: string;
    matched_court_case?: {
      id: number;
      case_number: string;
      title?: string | null;
    } | null;
    warnings?: string[];
  }[];
  headers?: string[];
  suggested_map?: Record<string, string>;
  import_key?: string;
  source_name?: string;
  court_id?: number | null;
  list_date?: string;
  meta?: {
    matched?: number;
    unmatched?: number;
    duplicates?: number;
    total_rows?: number;
    message?: string;
  };
  message?: string;
};

export async function importCauseListFile(
  file: File,
  options?: { courtId?: number | null; listDate?: string }
): Promise<CauseListImportPreview> {
  const form = new FormData();
  form.append("file", file);
  if (options?.courtId != null) form.append("court_id", String(options.courtId));
  if (options?.listDate) form.append("list_date", options.listDate);

  const payload = await apiClient<{ data: CauseListImportPreview; meta?: CauseListImportPreview["meta"] }>(
    "/api/v1/cause-lists/import",
    { method: "POST", body: form }
  );
  const data = unwrapData(payload);
  return { ...data, meta: (payload as { meta?: CauseListImportPreview["meta"] }).meta ?? data.meta };
}

export async function commitCauseListImport(input: {
  import_key: string;
  source_name: string;
  list_date: string;
  court_id?: number | null;
  entries: Record<string, string>[];
  manual_matches?: Record<string, number>;
}): Promise<{ data: unknown; meta?: { entries_count?: number; idempotent?: boolean } }> {
  const payload = await apiClient<{ data: unknown; meta?: { entries_count?: number; idempotent?: boolean } }>(
    "/api/v1/cause-lists/import-commit",
    { method: "POST", body: JSON.stringify(input) }
  );
  return payload;
}
