"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import Link from "next/link";
import { useParams, useRouter } from "next/navigation";
import { toast } from "sonner";
import { PageHeader } from "@/components/layout/PageHeader";
import { ClientForm } from "@/components/clients/ClientForm";
import { LoadingSkeleton } from "@/components/shared/LoadingSkeleton";
import { EmptyState } from "@/components/shared/EmptyState";
import { Card, CardContent } from "@/components/ui/card";
import { Button } from "@/components/ui/button";
import { fetchClient, updateClient } from "@/lib/api/clients";
import { ApiError } from "@/lib/api/client";
import { clientFormSchema } from "@/lib/validations/client";
import type { z } from "zod";

type ClientFormValues = z.infer<typeof clientFormSchema>;

export default function EditClientPage() {
  const params = useParams();
  const router = useRouter();
  const queryClient = useQueryClient();
  const id = params.id as string;

  const { data: client, isLoading, error } = useQuery({
    queryKey: ["client", id],
    queryFn: () => fetchClient(id),
  });

  const mutation = useMutation({
    mutationFn: (values: ClientFormValues) =>
      updateClient(id, {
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
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["client", id] });
      queryClient.invalidateQueries({ queryKey: ["clients"] });
      toast.success("Client updated");
      router.push(`/clients/${id}`);
    },
    onError: (err) => {
      toast.error(err instanceof Error ? err.message : "Update failed");
    },
  });

  if (isLoading) return <LoadingSkeleton rows={6} />;

  if (error instanceof ApiError && error.status === 404) {
    return (
      <EmptyState
        title="Client not found"
        action={
          <Button asChild variant="outline">
            <Link href="/clients">Back</Link>
          </Button>
        }
      />
    );
  }

  if (!client) return null;

  return (
    <div className="mx-auto max-w-3xl space-y-6">
      <PageHeader title="Edit client" description={client.name} />
      <Card>
        <CardContent className="pt-6">
          <ClientForm
            defaultValues={client}
            onSubmit={(values) => mutation.mutate(values)}
            submitting={mutation.isPending}
            submitLabel="Save changes"
          />
        </CardContent>
      </Card>
    </div>
  );
}