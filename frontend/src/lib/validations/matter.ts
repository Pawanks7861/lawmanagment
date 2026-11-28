import { z } from "zod";

const optionalId = z
  .union([z.number(), z.string(), z.null(), z.undefined()])
  .transform((v) => {
    if (v === "" || v === undefined || v === null) return null;
    const n = typeof v === "number" ? v : Number(v);
    return Number.isNaN(n) || n <= 0 ? null : n;
  });

export const partySchema = z.object({
  name: z.string().min(1, "Party name required"),
  party_type: z.string().optional().nullable(),
  side: z.string().optional().nullable(),
  mobile: z.string().optional().nullable(),
  email: z.string().optional().nullable(),
});

export const matterFormSchema = z.object({
  title: z.string().min(3, "Title is required"),
  client_id: z
    .union([z.number(), z.string()])
    .transform((v) => (typeof v === "number" ? v : Number(v)))
    .refine((v) => v >= 1, "Select a client"),
  category_id: optionalId,
  description: z.string().optional().nullable(),
  priority: z.enum(["low", "normal", "high", "urgent"]).default("normal"),
  assigned_advocate_id: optionalId,
  opened_date: z.string().optional().nullable(),
  parties: z.array(partySchema).default([]),
});

export type MatterFormValues = z.infer<typeof matterFormSchema>;

export const courtCaseFormSchema = z.object({
  case_number: z.string().min(1, "Case number required"),
  cnr_number: z.string().optional().nullable(),
  title: z.string().optional().nullable(),
  case_type: z.string().optional().nullable(),
  status: z.string().default("active"),
  filing_date: z.string().optional().nullable(),
  court_id: optionalId,
});

export type CourtCaseFormValues = z.infer<typeof courtCaseFormSchema>;