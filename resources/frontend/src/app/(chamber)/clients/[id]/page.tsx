"use client";

import Link from "next/link";
import { useParams, useRouter } from "next/navigation";
import { useQuery } from "@tanstack/react-query";
import { Pencil, Plus } from "lucide-react";
import { PageHeader } from "@/components/layout/PageHeader";
import { StatusBadge } from "@/components/shared/StatusBadge";
import { EmptyState } from "@/components/shared/EmptyState";
import { LoadingSkeleton } from "@/components/shared/LoadingSkeleton";
import { ConflictCheckPanel } from "@/components/shared/ConflictCheckPanel";
import { PermissionGuard } from "@/components/shared/PermissionGuard";
import { ClientDocumentsTab, ClientFeesTab } from "@/components/clients/ClientLinkedTabs";
import { fetchClient } from "@/lib/api/clients";
import { fetchMatters } from "@/lib/api/matters";
import { ApiError } from "@/lib/api/client";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Tabs, TabsContent, TabsList, TabsTrigger } from "@/components/ui/tabs";

export default function ClientDetailPage() {
  const params = useParams();
  const router = useRouter();
  const id = params.id as string;

  const { data: client, isLoading, error } = useQuery({
    queryKey: ["client", id],
    queryFn: () => fetchClient(id),
    retry: (count, err) => !(err instanceof ApiError && err.status === 404) && count < 1,
  });

  const { data: matters } = useQuery({
    queryKey: ["matters", "by-client", id],
    queryFn: () => fetchMatters({ client_id: id, per_page: 10 }),
    enabled: !!client,
  });

  if (isLoading) return <LoadingSkeleton rows={6} />;

  if (error instanceof ApiError && error.status === 404) {
    return (
      <EmptyState
        title="Client not found"
        description="This client does not exist or the API endpoint is not ready."
        action={
          <Button variant="outline" onClick={() => router.push("/clients")}>
            Back to clients
          </Button>
        }
      />
    );
  }

  if (!client) return null;

  return (
    <div className="space-y-5">
      <PageHeader
        breadcrumbs={[
          { label: "Clients", href: "/clients" },
          { label: client.client_number || "Client" },
        ]}
        title={client.name}
        meta={`${client.client_number} · ${client.client_type}`}
        status={<StatusBadge status={client.onboarding_status} />}
        action={
          <div className="flex flex-wrap gap-2">
            <PermissionGuard permission="matters.create">
              <Button asChild size="sm">
                <Link href={`/matters/new?client_id=${client.id}`}>
                  <Plus className="h-4 w-4" />
                  Create matter
                </Link>
              </Button>
            </PermissionGuard>
            <Button asChild variant="outline" size="sm">
              <Link href={`/clients/${client.id}/edit`}>
                <Pencil className="h-4 w-4" />
                Edit
              </Link>
            </Button>
          </div>
        }
      />

      <Tabs defaultValue="overview" className="space-y-4">
        <TabsList>
          <TabsTrigger value="overview">Overview</TabsTrigger>
          <TabsTrigger value="matters">Matters</TabsTrigger>
          <TabsTrigger value="documents">Documents</TabsTrigger>
          <TabsTrigger value="fees">Fees</TabsTrigger>
          <TabsTrigger value="notes">Communication</TabsTrigger>
        </TabsList>

        <TabsContent value="overview">
          <Card>
            <CardHeader>
              <CardTitle className="text-base flex items-center gap-2">
                Contact & profile
                <StatusBadge status={client.onboarding_status} />
              </CardTitle>
            </CardHeader>
            <CardContent className="grid gap-4 text-sm sm:grid-cols-2">
              <Field label="Contact person" value={client.contact_person} />
              <Field label="Mobile" value={client.mobile} />
              <Field label="Email" value={client.email} />
              <Field label="Alt. mobile" value={client.alt_mobile} />
              <Field label="City" value={client.city} />
              <Field label="State" value={client.state} />
              <Field label="District" value={client.district} />
              <Field label="PIN" value={client.pin_code} />
              <Field label="Language" value={client.preferred_language} />
              <Field label="Assigned advocate" value={client.assigned_advocate?.name} />
              <div className="sm:col-span-2">
                <p className="text-muted">Address</p>
                <p className="text-body whitespace-pre-wrap">{client.address || "—"}</p>
              </div>
              <div className="sm:col-span-2">
                <p className="text-muted">Notes</p>
                <p className="text-body whitespace-pre-wrap">{client.notes || "—"}</p>
              </div>
            </CardContent>
          </Card>
        </TabsContent>

        <TabsContent value="matters" className="space-y-4">
          <div className="flex justify-end">
            <PermissionGuard permission="matters.create">
              <Button asChild size="sm">
                <Link href={`/matters/new?client_id=${client.id}`}>
                  <Plus className="h-4 w-4" />
                  Create matter
                </Link>
              </Button>
            </PermissionGuard>
          </div>
          <ConflictCheckPanel clientId={client.id} names={[client.name]} title="Before opening a new matter" />
          <Card>
            <CardContent className="pt-6">
              {matters?.data?.length ? (
                <ul className="divide-y divide-border text-sm">
                  {matters.data.map((m) => (
                    <li key={m.id} className="flex items-center justify-between py-3">
                      <Link href={`/matters/${m.id}`} className="font-medium text-heading hover:text-antique-gold">
                        {m.title}
                      </Link>
                      <StatusBadge status={m.status} />
                    </li>
                  ))}
                </ul>
              ) : (
                <EmptyState title="No matters" description="Create a matter for this client." />
              )}
            </CardContent>
          </Card>
        </TabsContent>

        <TabsContent value="documents">
          <ClientDocumentsTab clientId={client.id} />
        </TabsContent>
        <TabsContent value="fees">
          <ClientFeesTab clientId={client.id} />
        </TabsContent>
        <TabsContent value="notes">
          <Card>
            <CardContent className="py-8 text-sm text-body whitespace-pre-wrap">
              {client.notes || "No client notes on file."}
            </CardContent>
          </Card>
        </TabsContent>
      </Tabs>
    </div>
  );
}

function Field({ label, value }: { label: string; value?: string | null }) {
  return (
    <div>
      <p className="text-muted">{label}</p>
      <p className="text-heading font-medium">{value || "—"}</p>
    </div>
  );
}
