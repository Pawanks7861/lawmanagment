"use client";

import { zodResolver } from "@hookform/resolvers/zod";
import { useMutation, useQuery } from "@tanstack/react-query";
import Link from "next/link";
import { useParams, useRouter } from "next/navigation";
import { useForm } from "react-hook-form";
import { toast } from "sonner";
import { PageHeader } from "@/components/layout/PageHeader";
import { Card, CardContent } from "@/components/ui/card";
import { Button } from "@/components/ui/button";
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
import { createMatterCourtCase } from "@/lib/api/matters";
import { courtCaseFormSchema } from "@/lib/validations/matter";
import type { z } from "zod";
import { ApiError } from "@/lib/api/client";

export default function NewCourtCasePage() {
  const params = useParams();
  const router = useRouter();
  const matterId = params.id as string;

  const { data: courts } = useQuery({
    queryKey: ["courts", "select"],
    queryFn: () => fetchCourts({ per_page: 100 }),
  });

  type CourtCaseFormInput = z.input<typeof courtCaseFormSchema>;
  type CourtCaseFormValues = z.infer<typeof courtCaseFormSchema>;

  const form = useForm<CourtCaseFormInput>({
    resolver: zodResolver(courtCaseFormSchema),
    defaultValues: { status: "active", case_number: "" },
  });

  const mutation = useMutation({
    mutationFn: (values: CourtCaseFormValues) =>
      createMatterCourtCase(matterId, {
        ...values,
        court_id: values.court_id ?? null,
        cnr_number: values.cnr_number || null,
        title: values.title || null,
        case_type: values.case_type || null,
        filing_date: values.filing_date || null,
      }),
    onSuccess: (courtCase) => {
      toast.success("Court case added");
      router.push(`/matters/${matterId}/cases/${courtCase.id}`);
    },
    onError: (error) => {
      if (error instanceof ApiError && error.status === 404) {
        toast.error("Court cases API is not available yet.");
        return;
      }
      toast.error(error instanceof Error ? error.message : "Failed to save");
    },
  });

  return (
    <div className="mx-auto max-w-xl space-y-6">
      <PageHeader
        title="New court case"
        description="Link a case number to this matter."
        action={
          <Button asChild variant="outline" size="sm">
            <Link href={`/matters/${matterId}`}>Back to matter</Link>
          </Button>
        }
      />
      <Card>
        <CardContent className="pt-6">
          <form
            onSubmit={form.handleSubmit((values) =>
              mutation.mutate(courtCaseFormSchema.parse(values))
            )}
            className="space-y-4"
          >
            <div className="space-y-2">
              <Label>Case number</Label>
              <Input {...form.register("case_number")} />
            </div>
            <div className="space-y-2">
              <Label>CNR number</Label>
              <Input {...form.register("cnr_number")} />
            </div>
            <div className="space-y-2">
              <Label>Title</Label>
              <Input {...form.register("title")} />
            </div>
            <div className="space-y-2">
              <Label>Case type</Label>
              <Input {...form.register("case_type")} />
            </div>
            <div className="space-y-2">
              <Label>Court</Label>
              <Select
                value={form.watch("court_id") ? String(form.watch("court_id")) : ""}
                onValueChange={(v) => form.setValue("court_id", v ? Number(v) : undefined)}
              >
                <SelectTrigger>
                  <SelectValue placeholder="Select court" />
                </SelectTrigger>
                <SelectContent>
                  {courts?.data?.map((court) => (
                    <SelectItem key={court.id} value={String(court.id)}>
                      {court.name}
                      {court.city ? ` · ${court.city}` : ""}
                    </SelectItem>
                  ))}
                </SelectContent>
              </Select>
            </div>
            <div className="space-y-2">
              <Label>Filing date</Label>
              <Input type="date" {...form.register("filing_date")} />
            </div>
            <Button type="submit" disabled={mutation.isPending}>
              {mutation.isPending ? "Saving…" : "Create court case"}
            </Button>
          </form>
        </CardContent>
      </Card>
    </div>
  );
}