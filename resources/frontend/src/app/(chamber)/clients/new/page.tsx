"use client";

import { useMutation, useQueryClient } from "@tanstack/react-query";
import { useRouter } from "next/navigation";
import { toast } from "sonner";
import { PageHeader } from "@/components/layout/PageHeader";
import { ClientForm } from "@/components/clients/ClientForm";
import { Card, CardContent } from "@/components/ui/card";
import { createClient } from "@/lib/api/clients";
import { ApiError } from "@/lib/api/client";
import { clientFormSchema } from "@/lib/validations/client";
import type { z } from "zod";

type ClientFormValues = z.infer<typeof clientFormSchema>;

export default function NewClientPage() {
  const router = useRouter();
  const queryClient = useQueryClient();

  const mutation = useMutation({
    mutationFn: (values: ClientFormValues) =>
      createClient({
        ...values,
        email: values.email || null,
        contact_person: values.contact_person || null,
        mobile: values.mobile || null,
        alt_mobile: values.alt_mobile || null,
        address: values.address || null,
        city: values.city || null,
        state: values.state || null,
        district: values.district || null,
        pin_code: values.pin_code || null,
        preferred_language: values.preferred_language || null,
        notes: values.notes || null,
        assigned_advocate_id: values.assigned_advocate_id || null,
      }),
    onSuccess: (client) => {
      queryClient.invalidateQueries({ queryKey: ["clients"] });
      toast.success("Client created");
      router.push(`/clients/${client.id}`);
    },
    onError: (error) => {
      if (error instanceof ApiError && error.status === 404) {
        toast.error("Clients API is not available yet.");
        return;
      }
      toast.error(error instanceof Error ? error.message : "Failed to create client");
    },
  });

  return (
    <div className="mx-auto max-w-3xl space-y-6">
      <PageHeader title="New client" description="Add a client to your chamber directory." />
      <Card>
        <CardContent className="pt-6">
          <ClientForm
            onSubmit={(values) => mutation.mutate(values)}
            submitting={mutation.isPending}
            submitLabel="Create client"
          />
        </CardContent>
      </Card>
    </div>
  );
}