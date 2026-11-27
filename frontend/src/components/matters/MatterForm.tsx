"use client";

import { zodResolver } from "@hookform/resolvers/zod";
import { Plus, Trash2 } from "lucide-react";
import { useFieldArray, useForm } from "react-hook-form";
import { useQuery } from "@tanstack/react-query";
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
import { ClientSelector } from "@/components/shared/ClientSelector";
import { ConflictCheckPanel } from "@/components/shared/ConflictCheckPanel";
import { fetchMatterCategories } from "@/lib/api/categories";
import { matterFormSchema } from "@/lib/validations/matter";
import type { z } from "zod";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";

type MatterFormValues = z.infer<typeof matterFormSchema>;
type MatterFormInput = z.input<typeof matterFormSchema>;

interface MatterFormProps {
  defaultValues?: Partial<MatterFormInput>;
  onSubmit: (values: MatterFormValues) => void | Promise<void>;
  submitting?: boolean;
  showConflictCheck?: boolean;
  submitLabel?: string;
}

export function MatterForm({
  defaultValues,
  onSubmit,
  submitting,
  showConflictCheck = true,
  submitLabel = "Create matter",
}: MatterFormProps) {
  const form = useForm<MatterFormInput>({
    resolver: zodResolver(matterFormSchema),
    defaultValues: {
      priority: "normal",
      parties: [],
      title: "",
      client_id: 0,
      ...defaultValues,
    },
  });

  const { fields, append, remove } = useFieldArray({
    control: form.control,
    name: "parties",
  });

  const { data: categories = [] } = useQuery({
    queryKey: ["matter-categories"],
    queryFn: fetchMatterCategories,
  });

  const clientIdRaw = form.watch("client_id");
  const clientId =
    typeof clientIdRaw === "number"
      ? clientIdRaw
      : clientIdRaw
        ? Number(clientIdRaw)
        : 0;
  const partyNames = fields.map((_, i) => form.watch(`parties.${i}.name`) ?? "");

  return (
    <form
      onSubmit={form.handleSubmit((values) => onSubmit(values as MatterFormValues))}
      className="space-y-6"
    >
      <Card>
        <CardHeader>
          <CardTitle className="text-base">Matter details</CardTitle>
        </CardHeader>
        <CardContent className="grid gap-4 sm:grid-cols-2">
          <div className="space-y-2 sm:col-span-2">
            <Label>Title</Label>
            <Input {...form.register("title")} />
            {form.formState.errors.title ? (
              <p className="text-xs text-red-600">{form.formState.errors.title.message}</p>
            ) : null}
          </div>
          <div className="space-y-2 sm:col-span-2">
            <Label>Client</Label>
            <ClientSelector
              value={clientId || null}
              onChange={(id) => form.setValue("client_id", id ?? 0, { shouldValidate: true })}
            />
            {form.formState.errors.client_id ? (
              <p className="text-xs text-red-600">{form.formState.errors.client_id.message}</p>
            ) : null}
          </div>
          <div className="space-y-2">
            <Label>Category</Label>
            <Select
              value={form.watch("category_id") ? String(form.watch("category_id")) : ""}
              onValueChange={(v) => form.setValue("category_id", v ? Number(v) : null)}
            >
              <SelectTrigger>
                <SelectValue placeholder="Select category" />
              </SelectTrigger>
              <SelectContent>
                {categories.map((c) => (
                  <SelectItem key={c.id} value={String(c.id)}>
                    {c.name}
                  </SelectItem>
                ))}
              </SelectContent>
            </Select>
          </div>
          <div className="space-y-2">
            <Label>Priority</Label>
            <Select
              value={form.watch("priority")}
              onValueChange={(v) =>
                form.setValue("priority", v as MatterFormValues["priority"])
              }
            >
              <SelectTrigger>
                <SelectValue />
              </SelectTrigger>
              <SelectContent>
                {["low", "normal", "high", "urgent"].map((p) => (
                  <SelectItem key={p} value={p}>
                    {p}
                  </SelectItem>
                ))}
              </SelectContent>
            </Select>
          </div>
          <div className="space-y-2">
            <Label>Opened date</Label>
            <Input type="date" {...form.register("opened_date")} />
          </div>
          <div className="space-y-2">
            <Label>Assigned advocate ID</Label>
            <Input
              type="number"
              {...form.register("assigned_advocate_id", {
                setValueAs: (v) =>
                  v === "" || v === null || v === undefined ? null : Number(v),
              })}
            />
          </div>
          <div className="space-y-2 sm:col-span-2">
            <Label>Description</Label>
            <Textarea rows={4} {...form.register("description")} />
          </div>
        </CardContent>
      </Card>

      <Card>
        <CardHeader className="flex flex-row items-center justify-between">
          <CardTitle className="text-base">Parties</CardTitle>
          <Button
            type="button"
            variant="outline"
            size="sm"
            onClick={() =>
              append({ name: "", party_type: "", side: "opposite", mobile: "", email: "" })
            }
          >
            <Plus className="h-4 w-4" />
            Add party
          </Button>
        </CardHeader>
        <CardContent className="space-y-4">
          {fields.length === 0 ? (
            <p className="text-sm text-muted">No parties added yet.</p>
          ) : (
            fields.map((field, index) => (
              <div
                key={field.id}
                className="grid gap-3 rounded-lg border border-border p-4 sm:grid-cols-2"
              >
                <div className="space-y-2 sm:col-span-2">
                  <Label>Name</Label>
                  <Input {...form.register(`parties.${index}.name`)} />
                </div>
                <div className="space-y-2">
                  <Label>Side</Label>
                  <Input {...form.register(`parties.${index}.side`)} placeholder="petitioner / respondent" />
                </div>
                <div className="space-y-2">
                  <Label>Type</Label>
                  <Input {...form.register(`parties.${index}.party_type`)} />
                </div>
                <Button
                  type="button"
                  variant="ghost"
                  size="sm"
                  className="sm:col-span-2 justify-start text-red-600"
                  onClick={() => remove(index)}
                >
                  <Trash2 className="h-4 w-4" />
                  Remove
                </Button>
              </div>
            ))
          )}
        </CardContent>
      </Card>

      {showConflictCheck ? (
        <ConflictCheckPanel clientId={clientId > 0 ? clientId : undefined} names={partyNames} />
      ) : null}

      <div className="flex justify-end">
        <Button type="submit" disabled={submitting}>
          {submitting ? "Saving…" : submitLabel}
        </Button>
      </div>
    </form>
  );
}