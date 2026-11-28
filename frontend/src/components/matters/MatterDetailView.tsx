"use client";

import Link from "next/link";
import { useQuery } from "@tanstack/react-query";
import { fetchMatter, fetchMatterCourtCases } from "@/lib/api/matters";
import { pdfExports } from "@/lib/api/exports";
import { toast } from "sonner";
import { ApiError } from "@/lib/api/client";
import { PageHeader } from "@/components/layout/PageHeader";
import { StatusBadge } from "@/components/shared/StatusBadge";
import { EmptyState } from "@/components/shared/EmptyState";
import { LoadingSkeleton } from "@/components/shared/LoadingSkeleton";
import { MatterDocumentsTab } from "@/components/documents/MatterDocumentsTab";
import {
  MatterFeesTab,
  MatterHearingsTab,
  MatterNotesTab,
  MatterTasksTab,
} from "@/components/matters/MatterLinkedTabs";
import {
  MatterOrdersTab,
  MatterPartiesTab,
  MatterTeamTab,
  MatterTimelineTab,
} from "@/components/matters/MatterExtendedTabs";
import { MatterQuickDrawers } from "@/components/matters/MatterQuickDrawers";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Tabs, TabsContent, TabsList, TabsTrigger } from "@/components/ui/tabs";

interface MatterDetailViewProps {
  matterId: string;
}

export function MatterDetailView({ matterId }: MatterDetailViewProps) {
  const {
    data: matter,
    isLoading,
    error,
  } = useQuery({
    queryKey: ["matter", matterId],
    queryFn: () => fetchMatter(matterId),
    retry: (count, err) => !(err instanceof ApiError && err.status === 404) && count < 1,
  });

  const { data: courtCases } = useQuery({
    queryKey: ["matter", matterId, "court-cases"],
    queryFn: () => fetchMatterCourtCases(matterId),
    enabled: !!matter,
  });

  if (isLoading) return <LoadingSkeleton rows={8} />;

  if (error instanceof ApiError && error.status === 404) {
    return (
      <EmptyState
        title="Matter not found"
        description="The matter may not exist yet or the API is not available."
        action={
          <Button asChild variant="outline">
            <Link href="/matters">Back to matters</Link>
          </Button>
        }
      />
    );
  }

  if (!matter) {
    return (
      <EmptyState
        title="Unable to load matter"
        description={error instanceof Error ? error.message : "Unknown error"}
      />
    );
  }

  const meta = [
    matter.matter_number,
    matter.client?.name,
    matter.category?.name,
  ]
    .filter(Boolean)
    .join(" · ");

  return (
    <div className="space-y-5">
      <PageHeader
        breadcrumbs={[
          { label: "Matters", href: "/matters" },
          { label: matter.matter_number || "Matter" },
        ]}
        title={matter.title}
        meta={meta}
        status={<StatusBadge status={matter.status} />}
        action={
          <div className="flex flex-wrap items-center gap-2">
            <Button
              size="sm"
              variant="outline"
              onClick={() =>
                pdfExports
                  .matterHistory(matter.id, matter.matter_number)
                  .catch((err: Error) => toast.error(err.message))
              }
            >
              Matter history PDF
            </Button>
            <MatterQuickDrawers matterId={matter.id} />
            <Button asChild size="sm">
              <Link href={`/matters/${matter.id}/cases/new`}>Add court case</Link>
            </Button>
          </div>
        }
      />

      <Tabs defaultValue="overview" className="space-y-4">
        <TabsList>
          <TabsTrigger value="overview">Overview</TabsTrigger>
          <TabsTrigger value="court-cases">Court Cases</TabsTrigger>
          <TabsTrigger value="parties">Parties</TabsTrigger>
          <TabsTrigger value="hearings">Hearings</TabsTrigger>
          <TabsTrigger value="documents">Documents</TabsTrigger>
          <TabsTrigger value="orders">Orders</TabsTrigger>
          <TabsTrigger value="tasks">Tasks</TabsTrigger>
          <TabsTrigger value="fees">Fees</TabsTrigger>
          <TabsTrigger value="notes">Notes</TabsTrigger>
          <TabsTrigger value="team">Team</TabsTrigger>
          <TabsTrigger value="timeline">Timeline</TabsTrigger>
        </TabsList>

        <TabsContent value="overview">
          <Card>
            <CardHeader>
              <CardTitle className="text-base">Summary</CardTitle>
            </CardHeader>
            <CardContent className="grid gap-4 sm:grid-cols-2 text-sm">
              <div>
                <p className="text-muted">Priority</p>
                <StatusBadge status={matter.priority} />
              </div>
              <div>
                <p className="text-muted">Category</p>
                <p className="text-heading font-medium">{matter.category?.name ?? "—"}</p>
              </div>
              <div className="sm:col-span-2">
                <p className="text-muted">Description</p>
                <p className="text-body whitespace-pre-wrap">{matter.description || "—"}</p>
              </div>
              <div>
                <p className="text-muted">Assigned advocate</p>
                <p className="text-heading">{matter.assigned_advocate?.name ?? "—"}</p>
              </div>
              <div>
                <p className="text-muted">Opened</p>
                <p className="text-heading">{matter.opened_date ?? "—"}</p>
              </div>
            </CardContent>
          </Card>
        </TabsContent>

        <TabsContent value="documents">
          <MatterDocumentsTab matterId={matter.id} />
        </TabsContent>

        <TabsContent value="court-cases">
          <Card>
            <CardHeader className="flex flex-row items-center justify-between">
              <CardTitle className="text-base">Court cases</CardTitle>
              <Button asChild size="sm" variant="outline">
                <Link href={`/matters/${matter.id}/cases/new`}>New case</Link>
              </Button>
            </CardHeader>
            <CardContent>
              {courtCases?.data?.length ? (
                <ul className="divide-y divide-border">
                  {courtCases.data.map((c) => (
                    <li key={c.id} className="flex items-center justify-between py-3 text-sm">
                      <div>
                        <Link
                          href={`/matters/${matter.id}/cases/${c.id}`}
                          className="font-medium text-heading hover:text-antique-gold"
                        >
                          {c.case_number}
                        </Link>
                        <p className="text-muted">{c.title ?? c.court?.name ?? "—"}</p>
                      </div>
                      <StatusBadge status={c.status} />
                    </li>
                  ))}
                </ul>
              ) : (
                <EmptyState
                  title="No court cases"
                  description="Link litigation matters to court case numbers."
                  action={
                    <Button asChild size="sm">
                      <Link href={`/matters/${matter.id}/cases/new`}>Add court case</Link>
                    </Button>
                  }
                />
              )}
            </CardContent>
          </Card>
        </TabsContent>

        <TabsContent value="hearings">
          <MatterHearingsTab matterId={matter.id} />
        </TabsContent>

        <TabsContent value="tasks">
          <MatterTasksTab matterId={matter.id} />
        </TabsContent>

        <TabsContent value="fees">
          <MatterFeesTab matterId={matter.id} />
        </TabsContent>

        <TabsContent value="notes">
          <MatterNotesTab matterId={matter.id} />
        </TabsContent>

        <TabsContent value="parties">
          <MatterPartiesTab matter={matter} />
        </TabsContent>

        <TabsContent value="orders">
          <MatterOrdersTab matterId={matter.id} />
        </TabsContent>

        <TabsContent value="team">
          <MatterTeamTab matterId={matter.id} />
        </TabsContent>

        <TabsContent value="timeline">
          <MatterTimelineTab matter={matter} />
        </TabsContent>
      </Tabs>
    </div>
  );
}