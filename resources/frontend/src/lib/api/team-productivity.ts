import { apiClient } from "./client";
import { unwrapData } from "./response";

export type TeamProductivityRow = {
  advocate_id: number;
  name: string;
  assigned_matters: number;
  upcoming_hearings: number;
  open_tasks: number;
  overdue_tasks: number;
  prep_pending: number;
  completed_tasks_30d: number;
};

export async function fetchTeamProductivity(): Promise<{
  rows: TeamProductivityRow[];
  scope: string;
  note?: string;
}> {
  const payload = await apiClient<{
    data: TeamProductivityRow[];
    meta?: { scope?: string; note?: string };
  }>("/api/v1/team/productivity");
  const rows = unwrapData(payload);
  return {
    rows: Array.isArray(rows) ? rows : [],
    scope: payload.meta?.scope ?? "chamber",
    note: payload.meta?.note,
  };
}
