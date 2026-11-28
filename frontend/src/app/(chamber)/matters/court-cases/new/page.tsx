"use client";

import { zodResolver } from "@hookform/resolvers/zod";
import { useMutation, useQuery } from "@tanstack/react-query";
import Link from "next/link";
import { useRouter, useSearchParams } from "next/navigation";
import { useEffect } from "react";
import { useForm } from "react-hook-form";
import { toast } from "sonner";
import { PageHeader } from "@/components/layout/PageHeader";
import { MatterSelector } from "@/components/shared/MatterSelector";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from "@/components/ui/select";
import { fetchCourts } from "@/lib/api/courts";
import { createCourtCase, fetchMatter } from "@/lib/api/matters";
import { ApiError } from "@/lib/api/client";
import { courtCaseFormSchema } from "@/lib/validations/matter";
import type { z } from "zod";

type CourtCaseFormInput = z.input<typeof courtCaseFormSchema> & { matter_id?: number };
type CourtCaseFormValues = z.infer<typeof courtCaseFormSchema> & { matter_id: number };

export default function NewGlobalCourtCasePage() {
  const router = useRouter();
  const searchParams = useSearchParams();
  const presetMatter = searchParams.get("matter_id");

  const { data: courts } = useQuery({
    queryKey: ["courts", "select"],
    queryFn: () => fetchCourts({ per_page: 100 }),
  });

  const form = useForm<CourtCaseFormInput>({
    resolver: zodResolver(courtCaseFormSchema),
    defaultValues: {
      status: "active",
      case_number: "",
      matter_id: presetMatter ? Number(presetMatter) : undefined,
    },
  });

  const matterId = form.watch("matter_id") ?? null;

  const { data: matter } = useQuery({
    queryKey: ["matter", matterId],
    queryFn: () => fetchMatter(matterId!),
    enabled: !!matterId,
  });

  useEffect(() => {
    if (presetMatter) {
      form.setValue("matter_id", Number(presetMatter));
    }
  }, [presetMatter, form]);

  const mutation = useMutation({
    mutationFn: (values: CourtCaseFormValues) =>
      createCourtCase({
        matter_id: values.matter_id,
        case_number: values.case_number,
        court_id: values.court_id ?? null,
        cnr_number: values.cnr_number || null,
        title: values.title || null,
        case_type: values.case_type || null,
        filing_date: values.filing_date || null,
        status: values.status || "active",
      }),
    onSuccess: (courtCase) => {
      toast.success("Court case registered");
      if (courtCase.matter_id) {
        router.push(`/matters/${courtCase.matter_id}/cases/${courtCase.id}`);
      } else {
        router.push("/matters/court-cases");
      }
    },
    onError: (error) => {
      toast.error(error instanceof ApiError ? error.message : "Failed to save court case");
    },
  });

  return (
    <div className="mx-auto max-w-2xl space-y-6">
      <PageHeader
        title="Add court case"
        description="Link a court proceeding to an existing matter. One matter may hold suits, appeals and interim applications."
        action={
          <Button asChild variant="outline" size="sm">
            <Link href="/matters/court-cases">Back to court cases</Link>
          </Button>
        }
      />

      <Card>
        <CardHeader>
          <CardTitle className="text-base">Matter linkage</CardTitle>
        </CardHeader>
        <CardContent className="space-y-4">
          <div className="space-y-2">
            <Label>Matter (required)</Label>
            <MatterSelector
              value={matterId}
              onChange={(id) => form.setValue("matter_id", id ?? undefined)}
            />
            {!matterId ? (
              <p className="text-xs text-muted">
                No matter yet?{" "}
                <Link href="/matters/new" className="text-antique-gold hover:underline">
                  Create a matter first
                </Link>
                .
              </p>
            ) : null}
          </div>
          {matter ? (
            <div className="rounded-md border border-border bg-warm-secondary/40 px-3 py-2 text-sm">
              <p className="font-medium text-heading">{matter.title}</p>
              <p className="text-xs text-muted">
                {matter.matter_number}
                {matter.client?.name ? ` · Client: ${matter.client.name}` : ""}
              </p>
            </div>
          ) : null}
        </CardContent>
      </Card>

      <Card>
        <CardHeader>
          <CardTitle className="text-base">Case registration</CardTitle>
        </CardHeader>
        <CardContent>
          <form
            onSubmit={form.handleSubmit((values) => {
              if (!values.matter_id) {
                toast.error("Select a matter before saving");
                return;
              }
              mutation.mutate(courtCaseFormSchema.parse(values) as CourtCaseFormValues & { matter_id: number });
            })}
            className="space-y-4"
          >
            <div className="grid gap-4 sm:grid-cols-2">
              <div className="space-y-2 sm:col-span-2">
                <Label>Case number</Label>
                <Input {...form.register("case_number")} required />
              </div>
              <div className="space-y-2">
                <Label>CNR number (optional)</Label>
                <Input {...form.register("cnr_number")} />
              </div>
              <div className="space-y-2">
                <Label>Filing date</Label>
                <Input type="date" {...form.register("filing_date")} />
              </div>
              <div className="space-y-2 sm:col-span-2">
                <Label>Case title</Label>
                <Input {...form.register("title")} placeholder="Short cause title" />
              </div>
              <div className="space-y-2">
                <Label>Case type</Label>
                <Input {...form.register("case_type")} placeholder="Civil / Criminal / Writ…" />
              </div>
              <div className="space-y-2">
                <Label>Status</Label>
                <Select
                  value={form.watch("status") ?? "active"}
                  onValueChange={(v) => form.setValue("status", v)}
                >
                  <SelectTrigger>
                    <SelectValue />
                  </SelectTrigger>
                  <SelectContent>
                    <SelectItem value="active">Active</SelectItem>
                    <SelectItem value="pending">Pending</SelectItem>
                    <SelectItem value="stayed">Stayed</SelectItem>
                    <SelectItem value="disposed">Disposed</SelectItem>
                    <SelectItem value="closed">Closed</SelectItem>
                  </SelectContent>
                </Select>
              </div>
              <div className="space-y-2 sm:col-span-2">
                <Label>Court</Label>
                <Select
                  value={form.watch("court_id") ? String(form.watch("court_id")) : ""}
                  onValueChange={(v) => form.setValue("court_id", v ? Number(v) : undefined)}
                >
                  <SelectTrigger>
                    <SelectValue placeholder="Select court" />
                  </SelectTrigger>
                  <SelectContent>
                    {(courts?.data ?? []).map((court) => (
                      <SelectItem key={court.id} value={String(court.id)}>
                        {court.name}
                        {court.city ? ` · ${court.city}` : ""}
                        {court.state ? `, ${court.state}` : ""}
                      </SelectItem>
                    ))}
                  </SelectContent>
                </Select>
                <p className="text-xs text-muted">
                  Manage chamber courts under Settings → Courts.
                </p>
              </div>
            </div>

            <div className="flex flex-wrap justify-end gap-2 pt-2">
              <Button type="button" variant="outline" onClick={() => router.push("/matters/court-cases")}>
                Cancel
              </Button>
              <Button
                type="button"
                variant="outline"
                disabled={mutation.isPending || !matterId}
                onClick={form.handleSubmit((values) => {
                  if (!values.matter_id) {
                    toast.error("Select a matter before saving");
                    return;
                  }
                  mutation.mutate(courtCaseFormSchema.parse(values) as CourtCaseFormValues & { matter_id: number }, {
                    onSuccess: (courtCase) => {
                      toast.success("Court case saved — add a hearing");
                      router.push(
                        `/hearings/new?matter_id=${courtCase.matter_id}&court_case_id=${courtCase.id}`
                      );
                    },
                  });
                })}
              >
                Save and add hearing
              </Button>
              <Button
                type="submit"
                disabled={mutation.isPending || !matterId}
                className="bg-antique-gold text-white hover:bg-hover-gold"
              >
                {mutation.isPending ? "Saving…" : "Save court case"}
              </Button>
            </div>
          </form>
        </CardContent>
      </Card>
    </div>
  );
}
