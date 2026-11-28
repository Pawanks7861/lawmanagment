import { apiClient, ApiError } from "./client";
import type {
  DashboardApiResponse,
  DashboardViewModel,
} from "@/types/dashboard";
import { getMockDashboardViewModel } from "@/lib/dashboard/mock";

export async function fetchDashboard(): Promise<DashboardViewModel> {
  const mock = getMockDashboardViewModel();

  try {
    const data = await apiClient<DashboardApiResponse>("/api/v1/dashboard");
    return {
      chamberId: data.chamber_id,
      counts: data.counts,
      stats: buildStats(data),
      hearings: data.upcoming_hearings?.length
        ? data.upcoming_hearings
        : mock.hearings,
      activities: data.recent_activities?.length
        ? data.recent_activities
        : mock.activities,
      caseStatus: data.case_status_overview?.length
        ? data.case_status_overview
        : mock.caseStatus,
      feesSummary: data.fees_summary?.length
        ? data.fees_summary
        : mock.feesSummary,
      calendarMarks: data.calendar_marks?.length
        ? data.calendar_marks
        : mock.calendarMarks,
      source: "api",
    };
  } catch (error) {
    if (error instanceof ApiError && error.status === 401) {
      throw error;
    }
    return { ...mock, source: "mock" };
  }
}

function buildStats(data: DashboardApiResponse) {
  const { counts } = data;
  return [
    {
      key: "clients",
      label: "Total Clients",
      value: counts.clients,
      change: "+12%",
      trend: "up" as const,
    },
    {
      key: "matters",
      label: "Active Matters",
      value: counts.open_matters,
      change: "+3",
      trend: "up" as const,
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
      trend: "up" as const,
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