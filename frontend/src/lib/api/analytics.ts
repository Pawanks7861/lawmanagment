import { apiClient } from "./client";
import { buildQueryString } from "./query";
import { unwrapData } from "./response";

export type PracticeAnalytics = {
  filters_applied: {
    date_from?: string | null;
    date_to?: string | null;
    advocate_id?: number | null;
    matter_id?: number | null;
  };
  matters: {
    total: number;
    active: number;
    closed: number;
    inactive_30d: number;
    by_category: Array<{ category: string; count: number }>;
    by_advocate: Array<{ advocate: string; count: number }>;
  };
  court_operations: {
    todays_hearings: number;
    upcoming_hearings: number;
    hearings_requiring_preparation: number;
    overdue_hearing_follow_ups: number;
    court_updates_pending: number;
    pending_legal_deadlines: number;
  };
  team_workload: {
    tasks_by_advocate: Array<{ advocate: string; count: number }>;
    overdue_tasks: number;
    pending_document_reviews: number;
    open_tasks: number;
    completed_tasks: number;
  };
  financial: {
    total_invoiced: string;
    payments_received: string;
    outstanding_fees: string;
    overdue_invoices: number;
    disclaimer: string;
  };
  links: Record<string, string>;
};

export async function fetchPracticeAnalytics(params: {
  date_from?: string;
  date_to?: string;
  advocate_id?: number;
  matter_id?: number;
} = {}): Promise<PracticeAnalytics> {
  const qs = buildQueryString(params);
  const payload = await apiClient<{ data: PracticeAnalytics }>(`/api/v1/dashboard/analytics${qs}`);
  return unwrapData(payload);
}
