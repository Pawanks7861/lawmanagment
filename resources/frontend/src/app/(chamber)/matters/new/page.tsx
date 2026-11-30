"use client";

import { useMutation, useQueryClient } from "@tanstack/react-query";
import { useRouter, useSearchParams } from "next/navigation";
import { Suspense } from "react";
import { toast } from "sonner";
import { PageHeader } from "@/components/layout/PageHeader";
import { MatterForm } from "@/components/matters/MatterForm";
import { createMatter } from "@/lib/api/matters";
import { ApiError } from "@/lib/api/client";
import { matterFormSchema } from "@/lib/validations/matter";
import type { z } from "zod";

type MatterFormValues = z.infer<typeof matterFormSchema>;

function NewMatterContent() {
  const router = useRouter();
  const searchParams = useSearchParams();
  const clientId = searchParams.get("client_id");
  const queryClient = useQueryClient();

  const mutation = useMutation({
    mutationFn: (values: MatterFormValues) =>
      createMatter({
        title: values.title,
        client_id: values.client_id,
        category_id: values.category_id ?? null,
        description: values.description || null,
        priority: values.priority,
        assigned_advocate_id: values.assigned_advocate_id ?? null,
        opened_date: values.opened_date || null,
        parties: values.parties,
      }),
    onSuccess: (matter) => {
      queryClient.invalidateQueries({ queryKey: ["matters"] });
      toast.success("Matter created");
      router.push(`/matters/${matter.id}`);
    },
    onError: (error) => {
      if (error instanceof ApiError && error.status === 404) {
        toast.error("Matters API is not available yet.");
        return;
      }
      toast.error(error instanceof Error ? error.message : "Failed to create matter");
    },
  });

  return (
    <div className="mx-auto max-w-3xl space-y-6">
      <PageHeader title="New matter" description="Open a new matter and assign the team." />
      <MatterForm
        defaultValues={{
          client_id: clientId ? Number(clientId) : undefined,
        }}
        onSubmit={(values) => mutation.mutate(values)}
        submitting={mutation.isPending}
      />
    </div>
  );
}

export default function NewMatterPage() {
  return (
    <Suspense fallback={null}>
      <NewMatterContent />
    </Suspense>
  );
}