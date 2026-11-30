/**
 * Demo dashboard samples are disabled.
 * Empty chambers must show zeros — not fabricated clients/hearings/fees.
 */
import type { DashboardViewModel } from "@/types/dashboard";

export function getMockDashboardViewModel(): DashboardViewModel {
  return {
    chamberId: 0,
    source: "mock",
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
    stats: [],
    hearings: [],
    activities: [],
    caseStatus: [],
    feesSummary: [],
    calendarMarks: [],
  };
}
