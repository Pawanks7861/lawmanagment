import { apiClient } from "./client";
import { buildQueryString } from "./query";

export type CourtDiaryRow = {
  id: number;
  hearing_date?: string | null;
  hearing_time?: string | null;
  court?: string | null;
  courtroom?: string | null;
  case_number?: string | null;
  case_title?: string | null;
  item_number?: string | null;
  purpose?: string | null;
  assigned_advocate?: string | null;
  preparation_status?: string | null;
  status?: string | null;
  outcome?: string | null;
  next_action?: string | null;
  matter_id?: number | null;
  links: {
    hearing: string;
    prepare: string;
    outcome: string;
  };
};

export async function fetchCourtDiary(params: {
  date?: string;
  court_id?: number;
  advocate_id?: number;
  per_page?: number;
  page?: number;
}): Promise<{ data: CourtDiaryRow[]; meta: Record<string, unknown> }> {
  const qs = buildQueryString(params);
  return apiClient(`/api/v1/hearings/diary${qs}`);
}
