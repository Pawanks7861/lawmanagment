import { apiClient, ApiError } from "./client";
import type {
  DashboardApiResponse,
  DashboardViewModel,
} from "@/types/dashboard";

function emptyDashboard(chamberId = 0): DashboardViewModel {
  return {
    chamberId,
    source: "api",
    counts: {
      clients: 0,
      matters: 0,
      open_matters: 0,
      upcoming_hearings: 0,
      pending_tasks: 0,
      documents: 0,
      invoices: 0,
      fee_entries_total: 0,
    },
    stats: [
      { key: "clients", label: "Total Clients", value: 0, change: "—", trend: "neutral" },
      { key: "matters", label: "Active Matters", value: 0, change: "—", trend: "neutral" },
      { key: "hearings", label: "Upcoming Hearings", value: 0, change: "—", trend: "neutral" },
      { key: "tasks", label: "Pending Tasks", value: 0, change: "Clear", trend: "up" },
      {
        key: "fees",
        label: "Fees Collected",
        value: formatCurrency(0),
        change: "YTD",
        trend: "neutral",
        isCurrency: true,
      },
    ],
    hearings: [],
    activities: [],
    caseStatus: [],
    feesSummary: [],
    calendarMarks: [],
  };
}

export async function fetchDashboard(): Promise<DashboardViewModel> {
  try {
    const data = await apiClient<DashboardApiResponse>("/api/v1/dashboard");
    return {
      chamberId: data.chamber_id,
      counts: data.counts,
      stats: buildStats(data),
      hearings: data.upcoming_hearings ?? [],
      activities: data.recent_activities ?? [],
      caseStatus: data.case_status_overview ?? [],
      feesSummary: data.fees_summary ?? [],
      calendarMarks: data.calendar_marks ?? [],
      source: "api",
    };
  } catch (error) {
    if (error instanceof ApiError && error.status === 401) {
      throw error;
    }
    // No sample/demo numbers when the API is down or empty.
    return emptyDashboard();
  }
}

function buildStats(data: DashboardApiResponse) {
  const { counts } = data;
  return [
    {
      key: "clients",
      label: "Total Clients",
      value: counts.clients,
      change: "—",
      trend: "neutral" as const,
    },
    {
      key: "matters",
      label: "Active Matters",
      value: counts.open_matters,
      change: "—",
      trend: "neutral" as const,
    },
    {
      key: "hearings",
      label: "Upcoming Hearings",
      value: counts.upcoming_hearings,
      change: "This week",
      trend: "neutral" as const,
    },
    {
      key: "tasks",
      label: "Pending Tasks",
      value: counts.pending_tasks,
      change: counts.pending_tasks > 0 ? "Action needed" : "Clear",
      trend: (counts.pending_tasks > 0 ? "down" : "up") as "down" | "up",
    },
    {
      key: "fees",
      label: "Fees Collected",
      value: formatCurrency(counts.fee_entries_total),
      change: "YTD",
      trend: "neutral" as const,
      isCurrency: true,
    },
  ];
}

function formatCurrency(amount: number): string {
  return new Intl.NumberFormat("en-IN", {
    style: "currency",
    currency: "INR",
    maximumFractionDigits: 0,
  }).format(amount);
}
