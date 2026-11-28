import { buildQueryString } from "./query";
import { authorizedBlobFetch, triggerBrowserDownload } from "./blob";
import type { ListParams } from "@/types/api";

export async function downloadPdf(
  path: string,
  filename: string,
  params: ListParams = {}
) {
  const qs = buildQueryString(params);
  const blob = await authorizedBlobFetch(`${path}${qs}`);
  triggerBrowserDownload(blob, filename);
}

export const pdfExports = {
  caseSummary: (courtCaseId: number) =>
    downloadPdf("/api/v1/exports/pdf/case-summary", `case-${courtCaseId}.pdf`, {
      court_case_id: courtCaseId,
    }),
  hearingSchedule: (params: ListParams) =>
    downloadPdf("/api/v1/exports/pdf/hearing-schedule", "hearing-schedule.pdf", params),
  dailyCauseList: (params: ListParams) =>
    downloadPdf("/api/v1/exports/pdf/daily-cause-list", "daily-cause-list.pdf", params),
  courtDiary: (params: ListParams) =>
    downloadPdf("/api/v1/exports/pdf/court-diary", "court-diary.pdf", params),
  clientStatement: (clientId: number) =>
    downloadPdf("/api/v1/exports/pdf/client-statement", `client-${clientId}.pdf`, {
      client_id: clientId,
    }),
  invoice: (invoiceId: number, invoiceNumber?: string) =>
    downloadPdf(
      "/api/v1/exports/pdf/invoice",
      `${invoiceNumber ?? `invoice-${invoiceId}`}.pdf`,
      { invoice_id: invoiceId }
    ),
  paymentReceipt: (paymentId: number) =>
    downloadPdf("/api/v1/exports/pdf/payment-receipt", `receipt-${paymentId}.pdf`, {
      payment_id: paymentId,
    }),
  matterHistory: (matterId: number, matterNumber?: string) =>
    downloadPdf(
      "/api/v1/exports/pdf/matter-history",
      `matter-${matterNumber ?? matterId}.pdf`,
      { matter_id: matterId }
    ),
  taskReport: (params: ListParams) =>
    downloadPdf("/api/v1/exports/pdf/task-report", "task-report.pdf", params),
  hearingSummary: (hearingId: number) =>
    downloadPdf("/api/v1/exports/pdf/hearing-summary", `hearing-${hearingId}.pdf`, {
      hearing_id: hearingId,
    }),
  generatedDocument: (generatedDocumentId: number, title?: string) =>
    downloadPdf(
      "/api/v1/exports/pdf/generated-document",
      `${title ? title.replace(/[^\w\-]+/g, "-").toLowerCase() : `draft-${generatedDocumentId}`}.pdf`,
      { generated_document_id: generatedDocumentId }
    ),
};