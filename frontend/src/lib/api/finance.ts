import { apiClient, ApiError } from "./client";
import {
  buildQueryString,
  DEFAULT_PAGE_SIZE,
  emptyPage,
  normalizePaginated,
} from "./query";
import { unwrapData } from "./response";
import type {
  FeeAgreement,
  FeeEntry,
  Invoice,
  InvoiceInput,
  ListParams,
  MatterExpense,
  PaginatedResponse,
  Payment,
  PaymentInput,
  ReportEnvelope,
} from "@/types/api";

function isNotFound(error: unknown): boolean {
  return error instanceof ApiError && error.status === 404;
}

async function fetchPaginated<T>(path: string, params: ListParams = {}): Promise<PaginatedResponse<T>> {
  const qs = buildQueryString({ per_page: DEFAULT_PAGE_SIZE, ...params });
  try {
    const data = await apiClient<PaginatedResponse<T> | T[]>(`${path}${qs}`);
    return normalizePaginated(data);
  } catch (error) {
    if (isNotFound(error)) return emptyPage<T>();
    throw error;
  }
}

export const fetchFeeAgreements = (params?: ListParams) =>
  fetchPaginated<FeeAgreement>("/api/v1/fee-agreements", params);

export const fetchFeeEntries = (params?: ListParams) =>
  fetchPaginated<FeeEntry>("/api/v1/fee-entries", params);

export const fetchInvoices = (params?: ListParams) =>
  fetchPaginated<Invoice>("/api/v1/invoices", params);

export const fetchMatterExpenses = (params?: ListParams) =>
  fetchPaginated<MatterExpense>("/api/v1/matter-expenses", params);

export const fetchPayments = (params?: ListParams) =>
  fetchPaginated<Payment>("/api/v1/payments", params);

export async function fetchInvoice(id: number | string): Promise<Invoice> {
  const payload = await apiClient<Invoice | { data: Invoice }>(`/api/v1/invoices/${id}`);
  return unwrapData(payload);
}

export async function createInvoice(input: InvoiceInput): Promise<Invoice> {
  const payload = await apiClient<Invoice | { data: Invoice }>("/api/v1/invoices", {
    method: "POST",
    body: JSON.stringify(input),
  });
  return unwrapData(payload);
}

export async function updateInvoice(
  id: number | string,
  input: Partial<InvoiceInput>
): Promise<Invoice> {
  const payload = await apiClient<Invoice | { data: Invoice }>(`/api/v1/invoices/${id}`, {
    method: "PUT",
    body: JSON.stringify(input),
  });
  return unwrapData(payload);
}

export async function createPayment(input: PaymentInput): Promise<Payment> {
  const payload = await apiClient<Payment | { data: Payment }>("/api/v1/payments", {
    method: "POST",
    body: JSON.stringify(input),
  });
  return unwrapData(payload);
}

export async function fetchPayment(id: number | string): Promise<Payment> {
  const payload = await apiClient<Payment | { data: Payment }>(`/api/v1/payments/${id}`);
  return unwrapData(payload);
}

export async function finalizeInvoice(id: number | string, tax_amount?: string): Promise<Invoice> {
  const payload = await apiClient<Invoice | { data: Invoice }>(`/api/v1/invoices/${id}/finalize`, {
    method: "POST",
    body: JSON.stringify(tax_amount ? { tax_amount } : {}),
  });
  return unwrapData(payload);
}

export async function voidInvoice(
  id: number | string,
  reason: string
): Promise<Invoice> {
  const payload = await apiClient<Invoice | { data: Invoice }>(`/api/v1/invoices/${id}/void`, {
    method: "POST",
    body: JSON.stringify({ reason }),
  });
  return unwrapData(payload);
}

export async function allocatePayment(
  paymentId: number | string,
  allocations: { invoice_id: number; amount: string }[]
): Promise<Payment> {
  const payload = await apiClient<Payment | { data: Payment }>(
    `/api/v1/payments/${paymentId}/allocate`,
    {
      method: "POST",
      body: JSON.stringify({ allocations }),
    }
  );
  return unwrapData(payload);
}

export async function fetchFeeCollectionsReport(
  params: ListParams = {}
): Promise<ReportEnvelope<{
  fees_recorded: string;
  payments_received: string;
  payment_count: number;
  fee_entry_count: number;
}>> {
  const qs = buildQueryString(params);
  const payload = await apiClient<{ data: ReportEnvelope<never> }>(
    `/api/v1/reports/fee-collections${qs}`
  );
  return unwrapData(payload);
}

export async function fetchOutstandingPaymentsReport(
  params: ListParams = {}
): Promise<
  ReportEnvelope<{
    total_outstanding: string;
    invoice_count: number;
    invoices: {
      id: number;
      invoice_number: string;
      client?: { id: number; name: string };
      outstanding_amount: string;
      due_date: string | null;
    }[];
  }>
> {
  const qs = buildQueryString(params);
  const payload = await apiClient<{ data: ReportEnvelope<never> }>(
    `/api/v1/reports/outstanding-payments${qs}`
  );
  return unwrapData(payload);
}