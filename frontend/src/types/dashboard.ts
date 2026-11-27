export interface DashboardCounts {
  clients: number;
  matters: number;
  open_matters: number;
  upcoming_hearings: number;
  pending_tasks: number;
  documents: number;
  invoices: number;
  fee_entries_total: number;
}

export interface DashboardApiResponse {
  chamber_id: number;
  counts: DashboardCounts;
  upcoming_hearings?: HearingItem[];
  recent_activities?: ActivityItem[];
  case_status_overview?: CaseStatusSlice[];
  fees_summary?: FeesMonthPoint[];
  calendar_marks?: number[];
}

export interface StatItem {
  key: string;
  label: string;
  value: number | string;
  change: string;
  trend: "up" | "down" | "neutral";
  isCurrency?: boolean;
}

export interface HearingItem {
  id: string;
  title: string;
  court: string;
  date: string;
  time: string;
  status: "confirmed" | "pending" | "urgent";
}

export interface ActivityItem {
  id: string;
  title: string;
  description: string;
  time: string;
  type: "document" | "task" | "client" | "fee" | "hearing";
}

export interface CaseStatusSlice {
  name: string;
  value: number;
  color: string;
}

export interface FeesMonthPoint {
  month: string;
  collected: number;
  billed: number;
}

export interface DashboardViewModel {
  chamberId: number;
  source: "api" | "mock";
  counts: DashboardCounts;
  stats: StatItem[];
  hearings: HearingItem[];
  activities: ActivityItem[];
  caseStatus: CaseStatusSlice[];
  feesSummary: FeesMonthPoint[];
  calendarMarks: number[];
}