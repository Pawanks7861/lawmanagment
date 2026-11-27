import type { TaskStatus } from "@/lib/status/lifecycle";

export type { TaskStatus } from "@/lib/status/lifecycle";

export interface PaginatedMeta {
  current_page: number;
  last_page: number;
  per_page: number;
  total: number;
}

export interface PaginatedResponse<T> {
  data: T[];
  meta: PaginatedMeta;
  links?: {
    first?: string | null;
    last?: string | null;
    prev?: string | null;
    next?: string | null;
  };
}

export type ClientType = "individual" | "company" | "organization" | "other";

export interface UserBrief {
  id: number;
  name: string;
  email?: string;
}

export interface Client {
  id: number;
  chamber_id: number;
  client_number: string;
  client_type: ClientType;
  name: string;
  contact_person: string | null;
  mobile: string | null;
  alt_mobile: string | null;
  email: string | null;
  address: string | null;
  city: string | null;
  state: string | null;
  district: string | null;
  pin_code: string | null;
  country: string;
  preferred_language: string | null;
  identification_details: Record<string, unknown> | null;
  notes: string | null;
  onboarding_status: string;
  assigned_advocate_id: number | null;
  assigned_advocate?: UserBrief | null;
  matters_count?: number;
  created_at?: string;
  updated_at?: string;
}

export interface ClientInput {
  client_type: ClientType;
  name: string;
  contact_person?: string | null;
  mobile?: string | null;
  alt_mobile?: string | null;
  email?: string | null;
  address?: string | null;
  city?: string | null;
  state?: string | null;
  district?: string | null;
  pin_code?: string | null;
  country?: string;
  preferred_language?: string | null;
  notes?: string | null;
  onboarding_status?: string;
  assigned_advocate_id?: number | null;
}

export interface MatterCategory {
  id: number;
  name: string;
  slug: string;
  is_active?: boolean;
}

export interface MatterPartyLink {
  id: number;
  matter_id: number;
  party_id: number | null;
  side: string | null;
  party?: Party | null;
}

export interface MatterAssignment {
  id: number;
  matter_id: number;
  user_id: number;
  role: string | null;
  assigned_at?: string | null;
  user?: UserBrief | null;
}

export interface MatterEvent {
  id: number;
  matter_id: number;
  event_type: string;
  title: string | null;
  description: string | null;
  occurred_at?: string | null;
  metadata?: Record<string, unknown> | null;
  creator?: UserBrief | null;
}

export interface CourtOrder {
  id: number;
  matter_id: number | null;
  court_case_id: number | null;
  hearing_id: number | null;
  order_number: string | null;
  order_date: string | null;
  summary: string | null;
  file_path?: string | null;
  created_at?: string;
}

export interface Matter {
  id: number;
  chamber_id: number;
  matter_number: string;
  title: string;
  client_id: number;
  category_id: number | null;
  description: string | null;
  assigned_advocate_id: number | null;
  opened_date: string | null;
  priority: string;
  stage: string | null;
  status: string;
  fee_arrangement: string | null;
  confidentiality: string;
  client?: Client;
  category?: MatterCategory | null;
  assigned_advocate?: UserBrief | null;
  court_cases_count?: number;
  matter_parties?: MatterPartyLink[];
  assignments?: MatterAssignment[];
  events?: MatterEvent[];
  court_cases?: CourtCase[];
  created_at?: string;
  updated_at?: string;
}

export interface MatterInput {
  title: string;
  client_id: number;
  category_id?: number | null;
  description?: string | null;
  priority?: string;
  assigned_advocate_id?: number | null;
  opened_date?: string | null;
  status?: string;
  stage?: string | null;
  parties?: PartyInput[];
}

export interface Party {
  id: number;
  chamber_id: number;
  name: string;
  party_type: string | null;
  contact_person: string | null;
  mobile: string | null;
  email: string | null;
  address: string | null;
  city: string | null;
  state: string | null;
  side?: string | null;
}

export interface PartyInput {
  name: string;
  party_type?: string | null;
  side?: string | null;
  mobile?: string | null;
  email?: string | null;
}

export interface CourtCase {
  id: number;
  chamber_id: number;
  matter_id: number | null;
  court_id: number | null;
  case_number: string;
  cnr_number: string | null;
  title: string | null;
  case_type: string | null;
  status: string;
  filing_date: string | null;
  court?: Court | null;
  matter?: {
    id: number;
    title: string;
    matter_number: string;
    client_id?: number;
    client?: { id: number; name: string } | null;
    assigned_advocate?: UserBrief | null;
  } | null;
  next_hearing?: {
    id: number;
    scheduled_at: string | null;
    title?: string | null;
    status?: string;
  } | null;
  created_at?: string;
  updated_at?: string;
}

export interface CourtCaseInput {
  matter_id?: number | null;
  court_id?: number | null;
  case_number: string;
  cnr_number?: string | null;
  title?: string | null;
  case_type?: string | null;
  status?: string;
  filing_date?: string | null;
}

export interface Court {
  id: number;
  chamber_id: number;
  name: string;
  court_type: string | null;
  city: string | null;
  state: string | null;
  is_active: boolean;
}

export interface ConflictMatch {
  id: number;
  type: "client" | "party" | "matter";
  name: string;
  reason?: string;
  client_id?: number;
  matter_id?: number;
}

export interface ConflictCheckPayload {
  q?: string;
  query?: string;
  name?: string;
  client_name?: string;
  opposing_party?: string;
  client_id?: number;
  party_names?: string[];
}

export interface ConflictCheckResult {
  matches: ConflictMatch[];
  message?: string;
}

export interface ListParams {
  page?: number;
  per_page?: number;
  search?: string;
  sort?: string;
  [key: string]: string | number | undefined;
}

export type HearingStatus =
  | "scheduled"
  | "completed"
  | "adjourned"
  | "cancelled"
  | string;

export type PreparationStatus =
  | "not_started"
  | "in_progress"
  | "ready"
  | string;

export interface Hearing {
  id: number;
  chamber_id?: number;
  matter_id: number | null;
  court_case_id?: number | null;
  court_id: number | null;
  title: string;
  scheduled_at: string;
  scheduled_time?: string | null;
  hearing_time?: string | null;
  approximate_time?: string | null;
  courtroom?: string | null;
  item_number?: string | null;
  court_name?: string | null;
  status: HearingStatus;
  available_actions?: string[];
  preparation_status?: PreparationStatus | null;
  preparation_confirmed_at?: string | null;
  case_brief?: string | null;
  court_date_verified?: boolean;
  advocate_id?: number | null;
  assigned_advocate?: UserBrief | null;
  matter?: Matter | null;
  court?: Court | null;
  court_case?: CourtCase | null;
  outcome?: string | null;
  next_hearing_date?: string | null;
  notes?: string | null;
  created_at?: string;
  updated_at?: string;
}

export interface HearingInput {
  matter_id: number;
  court_case_id?: number | null;
  court_id?: number | null;
  title?: string;
  scheduled_at: string;
  scheduled_time?: string | null;
  status?: string;
  notes?: string | null;
  advocate_id?: number | null;
}

export interface HearingCompleteInput {
  outcome: string;
  outcome_summary?: string;
  next_hearing_date?: string | null;
  confirm_next_hearing_date?: boolean;
  follow_up_tasks?: Array<{ title: string; description?: string; due_date?: string; assigned_to?: number }>;
  fee?: { amount: string | number; description?: string; entry_date?: string };
  expense?: { amount: string | number; description?: string; category?: string };
  preparation_status?: PreparationStatus;
  status?: HearingStatus;
}

export interface CalendarHearingEvent {
  id: number;
  title: string;
  start: string;
  end?: string | null;
  court_id?: number | null;
  advocate_id?: number | null;
  matter_id?: number | null;
  status?: string;
  court_name?: string | null;
}

export type CauseListSource = "manual" | "imported" | "unverified";

export interface CauseListEntry {
  id: number;
  list_date: string;
  court_id: number | null;
  court?: Court | null;
  case_number?: string | null;
  party_names?: string | null;
  item_number?: string | null;
  bench?: string | null;
  source: CauseListSource;
  status?: string;
  raw_data?: Record<string, unknown> | null;
  created_at?: string;
}

export interface CauseListInput {
  list_date: string;
  court_id?: number | null;
  case_number?: string;
  party_names?: string;
  item_number?: string;
  bench?: string;
  source?: CauseListSource;
}

export interface Task {
  id: number;
  matter_id: number | null;
  title: string;
  description?: string | null;
  status: TaskStatus;
  available_actions?: string[];
  priority?: string;
  due_at?: string | null;
  assignee_id?: number | null;
  assignee?: UserBrief | null;
  matter?: Matter | null;
  created_at?: string;
  updated_at?: string;
}

export interface TaskInput {
  matter_id?: number | null;
  title: string;
  description?: string | null;
  status?: TaskStatus;
  priority?: string;
  due_at?: string | null;
  assignee_id?: number | null;
}

export interface LegalDeadline {
  id: number;
  matter_id: number | null;
  title: string;
  deadline_at: string;
  deadline_type?: string | null;
  status?: string;
  matter?: Matter | null;
  notes?: string | null;
  created_at?: string;
}

export interface LegalDeadlineInput {
  matter_id?: number | null;
  title: string;
  deadline_at: string;
  deadline_type?: string | null;
  notes?: string | null;
}

export interface NotificationItem {
  id: number;
  title: string;
  body?: string | null;
  read_at: string | null;
  created_at: string;
  type?: string;
  link?: string | null;
}

export interface NotificationsPayload {
  data?: NotificationItem[];
  unread_count?: number;
}

export const DOCUMENT_CATEGORIES = [
  "petitions",
  "applications",
  "affidavits",
  "replies",
  "written_statements",
  "evidence",
  "orders",
  "judgments",
  "contracts",
  "notices",
  "client_documents",
  "internal_drafts",
] as const;

export type DocumentCategory = (typeof DOCUMENT_CATEGORIES)[number];

export interface DocumentRecord {
  id: number;
  matter_id: number | null;
  title: string;
  description: string | null;
  category: DocumentCategory | string;
  document_type: string | null;
  original_filename: string | null;
  mime_type: string | null;
  file_size: number | null;
  scan_status: string;
  available_actions?: string[];
  uploaded_by?: UserBrief | null;
  versions_count?: number;
  created_at?: string;
  updated_at?: string;
}

export interface DocumentVersion {
  id: number;
  document_id: number;
  version_number: number;
  original_filename: string | null;
  mime_type: string | null;
  file_size: number | null;
  scan_status: string;
  created_at?: string;
}

export interface DocumentShare {
  id: number;
  document_id: number;
  shared_with_user_id: number;
  expires_at?: string | null;
  sharedWith?: UserBrief;
  shared_with?: UserBrief;
}

export interface DocumentTemplate {
  id: number;
  name: string;
  template_type: string | null;
  body: string;
  variables: string[] | null;
  is_active: boolean;
  template_disclaimer?: string;
  created_at?: string;
}

export interface GeneratedDocumentDraft {
  id: number;
  document_template_id: number;
  matter_id: number;
  title: string;
  status: string;
  available_actions?: string[];
  body: string;
  context?: Record<string, string> | null;
  template_disclaimer?: string;
  matter?: {
    id: number;
    title: string;
    matter_number: string;
    client?: { id: number; name: string; client_number?: string } | null;
  } | null;
  template?: { id: number; name: string; template_type?: string | null } | null;
  generator?: { id: number; name: string } | null;
  created_at?: string;
  updated_at?: string;
}

export interface TemplatePreviewResult {
  title?: string;
  body: string;
  context?: Record<string, string>;
  missing_placeholders?: string[];
  court_cases?: {
    id: number;
    case_number: string;
    title?: string | null;
    court_name?: string | null;
  }[];
  selected_court_case_id?: number | null;
  template_disclaimer?: string;
}

export interface FeeAgreement {
  id: number;
  matter_id: number | null;
  title: string;
  agreement_type: string;
  amount: string;
  currency: string;
  terms: string | null;
  effective_from: string | null;
  status: string;
  matter?: { id: number; title: string; matter_number: string } | null;
  created_at?: string;
}

export interface FeeEntry {
  id: number;
  matter_id: number | null;
  hearing_id: number | null;
  fee_agreement_id: number | null;
  description: string;
  amount: string;
  entry_date: string | null;
  matter?: { id: number; title: string; matter_number: string } | null;
  created_at?: string;
}

export interface InvoiceItem {
  id?: number;
  description: string;
  quantity?: string;
  unit_price: string;
  line_type?: string | null;
  amount?: string;
}

export interface InvoicePaymentAllocation {
  id: number;
  amount: string;
  payment_id: number;
  payment?: {
    id: number;
    payment_number: string;
    receipt_number?: string | null;
    payment_date: string | null;
    payment_method: string | null;
    reference: string | null;
  } | null;
}

export interface Invoice {
  id: number;
  invoice_number: string;
  client_id: number | null;
  matter_id: number | null;
  invoice_date: string | null;
  due_date: string | null;
  subtotal: string;
  discount_amount: string;
  tax_amount: string;
  total_amount: string;
  amount_paid: string;
  outstanding_amount: string;
  currency: string;
  status: string;
  available_actions?: string[];
  notes: string | null;
  void_reason?: string | null;
  finalized_at?: string | null;
  client?: { id: number; name: string; client_number?: string } | null;
  matter?: { id: number; title: string; matter_number: string } | null;
  items?: InvoiceItem[];
  payment_allocations?: InvoicePaymentAllocation[];
  created_at?: string;
}

export interface InvoiceInput {
  client_id?: number | null;
  matter_id?: number | null;
  invoice_date?: string | null;
  due_date?: string | null;
  notes?: string | null;
  discount_amount?: string | number | null;
  tax_amount?: string | number | null;
  items: InvoiceItem[];
}

export interface PaymentInput {
  client_id?: number | null;
  amount: string | number;
  payment_date?: string | null;
  payment_method?: string | null;
  reference?: string | null;
  notes?: string | null;
  allocations?: { invoice_id: number; amount: string | number }[];
}

export interface PaymentAllocation {
  id?: number;
  invoice_id: number;
  amount: string;
  invoice?: { id: number; invoice_number: string };
}

export interface Payment {
  id: number;
  payment_number: string;
  receipt_number?: string | null;
  client_id: number | null;
  amount: string;
  unallocated_amount: string;
  payment_date: string | null;
  payment_method: string | null;
  reference: string | null;
  notes: string | null;
  client?: { id: number; name: string } | null;
  allocations?: PaymentAllocation[];
  created_at?: string;
}

export interface MatterExpense {
  id: number;
  matter_id: number | null;
  description: string;
  amount: string;
  expense_date: string | null;
  category: string | null;
  matter?: { id: number; title: string; matter_number: string } | null;
  created_at?: string;
}

export interface ReportEnvelope<T> {
  report: string;
  generated_at: string;
  filters: Record<string, unknown>;
  result: T;
}

export interface SearchResultItem {
  type: string;
  id: number;
  label: string;
  href?: string;
}

export interface ChamberTeamMember {
  id: number;
  user_id: number;
  name?: string;
  email?: string;
  designation?: string | null;
  is_owner?: boolean;
  status?: string;
  joined_at?: string;
  roles?: string[];
}

export interface TeamInvitation {
  id: number;
  email: string;
  role: string;
  status?: string;
  client?: { id: number; name: string };
  created_at?: string;
}