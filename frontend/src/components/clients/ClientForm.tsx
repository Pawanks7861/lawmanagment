"use client";

import { zodResolver } from "@hookform/resolvers/zod";
import { useForm } from "react-hook-form";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Textarea } from "@/components/ui/textarea";
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from "@/components/ui/select";
import { clientFormSchema } from "@/lib/validations/client";
import type { z } from "zod";
import type { Client } from "@/types/api";

const CLIENT_TYPES = [
  { value: "individual", label: "Individual" },
  { value: "company", label: "Company" },
  { value: "organization", label: "Organization" },
  { value: "other", label: "Other" },
] as const;

const STATUSES = [
  { value: "active", label: "Active" },
  { value: "prospect", label: "Prospect" },
  { value: "inactive", label: "Inactive" },
];

type ClientFormValues = z.infer<typeof clientFormSchema>;
type ClientFormInput = z.input<typeof clientFormSchema>;

function clientToForm(client: Client): ClientFormInput {
  return {
    client_type: client.client_type,
    name: client.name,
    contact_person: client.contact_person ?? "",
    mobile: client.mobile ?? "",
    alt_mobile: client.alt_mobile ?? "",
    email: client.email ?? "",
    address: client.address ?? "",
    city: client.city ?? "",
    state: client.state ?? "",
    district: client.district ?? "",
    pin_code: client.pin_code ?? "",
    country: client.country || "India",
    preferred_language: client.preferred_language ?? "",
    notes: client.notes ?? "",
    onboarding_status: client.onboarding_status || "active",
    assigned_advocate_id: client.assigned_advocate_id ?? undefined,
  };
}

interface ClientFormProps {
  defaultValues?: Partial<ClientFormInput> | Client;
  onSubmit: (values: ClientFormValues) => void | Promise<void>;
  submitting?: boolean;
  submitLabel?: string;
}

export function ClientForm({
  defaultValues,
  onSubmit,
  submitting,
  submitLabel = "Save client",
}: ClientFormProps) {
  const initial =
    defaultValues && "id" in defaultValues
      ? clientToForm(defaultValues as Client)
      : {
          client_type: "individual" as const,
          country: "India",
          onboarding_status: "active",
          ...defaultValues,
        };

  const form = useForm<ClientFormInput>({
    resolver: zodResolver(clientFormSchema),
    defaultValues: initial,
  });

  return (
    <form
      onSubmit={form.handleSubmit((values) =>
        onSubmit(clientFormSchema.parse(values))
      )}
      className="space-y-6"
    >
      <div className="grid gap-4 sm:grid-cols-2">
        <div className="space-y-2">
          <Label htmlFor="client_type">Client type</Label>
          <Select
            value={form.watch("client_type")}
            onValueChange={(v) =>
              form.setValue("client_type", v as ClientFormValues["client_type"])
            }
          >
            <SelectTrigger id="client_type">
              <SelectValue />
            </SelectTrigger>
            <SelectContent>
              {CLIENT_TYPES.map((t) => (
                <SelectItem key={t.value} value={t.value}>
                  {t.label}
                </SelectItem>
              ))}
            </SelectContent>
          </Select>
        </div>
        <div className="space-y-2">
          <Label htmlFor="onboarding_status">Status</Label>
          <Select
            value={form.watch("onboarding_status")}
            onValueChange={(v) => form.setValue("onboarding_status", v)}
          >
            <SelectTrigger id="onboarding_status">
              <SelectValue />
            </SelectTrigger>
            <SelectContent>
              {STATUSES.map((s) => (
                <SelectItem key={s.value} value={s.value}>
                  {s.label}
                </SelectItem>
              ))}
            </SelectContent>
          </Select>
        </div>
        <div className="space-y-2 sm:col-span-2">
          <Label htmlFor="name">Name</Label>
          <Input id="name" {...form.register("name")} />
          {form.formState.errors.name ? (
            <p className="text-xs text-red-600">{form.formState.errors.name.message}</p>
          ) : null}
        </div>
        <div className="space-y-2">
          <Label htmlFor="contact_person">Contact person</Label>
          <Input id="contact_person" {...form.register("contact_person")} />
        </div>
        <div className="space-y-2">
          <Label htmlFor="mobile">Mobile</Label>
          <Input id="mobile" {...form.register("mobile")} />
        </div>
        <div className="space-y-2">
          <Label htmlFor="alt_mobile">Alt. mobile</Label>
          <Input id="alt_mobile" {...form.register("alt_mobile")} />
        </div>
        <div className="space-y-2">
          <Label htmlFor="email">Email</Label>
          <Input id="email" type="email" {...form.register("email")} />
          {form.formState.errors.email ? (
            <p className="text-xs text-red-600">{form.formState.errors.email.message}</p>
          ) : null}
        </div>
        <div className="space-y-2 sm:col-span-2">
          <Label htmlFor="address">Address</Label>
          <Textarea id="address" rows={2} {...form.register("address")} />
        </div>
        <div className="space-y-2">
          <Label htmlFor="city">City</Label>
          <Input id="city" {...form.register("city")} />
        </div>
        <div className="space-y-2">
          <Label htmlFor="district">District</Label>
          <Input id="district" {...form.register("district")} />
        </div>
        <div className="space-y-2">
          <Label htmlFor="state">State</Label>
          <Input id="state" {...form.register("state")} />
        </div>
        <div className="space-y-2">
          <Label htmlFor="pin_code">PIN code</Label>
          <Input id="pin_code" {...form.register("pin_code")} />
        </div>
        <div className="space-y-2">
          <Label htmlFor="preferred_language">Preferred language</Label>
          <Input id="preferred_language" {...form.register("preferred_language")} />
        </div>
        <div className="space-y-2">
          <Label htmlFor="assigned_advocate_id">Assigned advocate ID</Label>
          <Input
            id="assigned_advocate_id"
            type="number"
            min={0}
            {...form.register("assigned_advocate_id")}
          />
          <p className="text-[11px] text-muted">Team picker will replace this when the team API ships.</p>
        </div>
        <div className="space-y-2 sm:col-span-2">
          <Label htmlFor="notes">Notes</Label>
          <Textarea id="notes" rows={4} {...form.register("notes")} />
        </div>
      </div>
      <div className="flex justify-end gap-2">
        <Button type="submit" disabled={submitting}>
          {submitting ? "Saving…" : submitLabel}
        </Button>
      </div>
    </form>
  );
}