import { z } from "zod";

const optionalId = z
  .union([z.number(), z.string(), z.null(), z.undefined()])
  .transform((v) => {
    if (v === "" || v === undefined || v === null) return null;
    const n = typeof v === "number" ? v : Number(v);
    return Number.isNaN(n) ? null : n;
  });

export const clientFormSchema = z.object({
  client_type: z.enum(["individual", "company", "organization", "other"]),
  name: z.string().min(2, "Name is required"),
  contact_person: z.string().optional().nullable(),
  mobile: z.string().optional().nullable(),
  alt_mobile: z.string().optional().nullable(),
  email: z
    .string()
    .optional()
    .nullable()
    .refine((v) => !v || /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v), {
      message: "Invalid email",
    }),
  address: z.string().optional().nullable(),
  city: z.string().optional().nullable(),
  state: z.string().optional().nullable(),
  district: z.string().optional().nullable(),
  pin_code: z.string().optional().nullable(),
  country: z.string().default("India"),
  preferred_language: z.string().optional().nullable(),
  notes: z.string().optional().nullable(),
  onboarding_status: z.string().default("active"),
  assigned_advocate_id: optionalId,
});

export type ClientFormValues = z.infer<typeof clientFormSchema>;