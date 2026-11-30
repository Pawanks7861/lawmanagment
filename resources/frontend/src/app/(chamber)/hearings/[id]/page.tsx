"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import Link from "next/link";
import { useParams, useSearchParams } from "next/navigation";
import { Suspense, useState } from "react";
import { format, parseISO, isValid } from "date-fns";
import { toast } from "sonner";
import { PageHeader } from "@/components/layout/PageHeader";
import { StatusBadge } from "@/components/shared/StatusBadge";
import { LoadingSkeleton } from "@/components/shared/LoadingSkeleton";
import { EmptyState } from "@/components/shared/EmptyState";
import { HearingPreparationPanel } from "@/components/hearings/HearingPreparationPanel";
import { completeHearing, fetchHearing } from "@/lib/api/hearings";
import { draftHearingClientUpdate } from "@/lib/api/hearing-prep";
import { pdfExports } from "@/lib/api/exports";
import { toastTransitionError } from "@/lib/api/transition-errors";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Textarea } from "@/components/ui/textarea";
import { Checkbox } from "@/components/ui/checkbox";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Tabs, TabsContent, TabsList, TabsTrigger } from "@/components/ui/tabs";

function fmtDate(value?: string | null) {
  if (!value) return "—";
  try {
    const d = parseISO(value);
    return isValid(d) ? format(d, "dd MMM yyyy") : value;
  } catch {
    return value;
  }
}

function HearingDetailInner() {
  const params = useParams();
  const search = useSearchParams();
  const id = params.id as string;
  const defaultTab = search.get("tab") === "preparation" ? "preparation" : "overview";
  const queryClient = useQueryClient();

  const { data: hearing, isLoading } = useQuery({
    queryKey: ["hearing", id],
    queryFn: () => fetchHearing(id),
  });

  const [outcome, setOutcome] = useState("");
  const [summary, setSummary] = useState("");
  const [nextDate, setNextDate] = useState("");
  const [confirmNext, setConfirmNext] = useState(false);
  const [followUp, setFollowUp] = useState("");
  const [feeAmount, setFeeAmount] = useState("");

  const completeMutation = useMutation({
    mutationFn: () =>
      completeHearing(id, {
        outcome,
        outcome_summary: summary || undefined,
        next_hearing_date: nextDate || null,
        confirm_next_hearing_date: nextDate ? confirmNext : undefined,
        follow_up_tasks: followUp.trim()
          ? [{ title: followUp.trim() }]
          : undefined,
        fee: feeAmount
          ? { amount: feeAmount, description: "Hearing appearance fee" }
          : undefined,
      }),
    onSuccess: async () => {
      toast.success("Hearing outcome saved");
      queryClient.invalidateQueries({ queryKey: ["hearing", id] });
      try {
        await draftHearingClientUpdate(id);
        toast.message("Client update draft created — approve before portal publish.");
      } catch {
        /* optional */
      }
    },
    onError: (error) => toast.error(toastTransitionError(error)),
  });

  if (isLoading) return <LoadingSkeleton rows={6} />;
  if (!hearing) {
    return (
      <EmptyState
        title="Hearing not found"
        description="This hearing may not exist or the API returned 404."
        action={
          <Button asChild variant="outline">
            <Link href="/hearings">Back to hearings</Link>
          </Button>
        }
      />
    );
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title={hearing.title}
        description={[
          fmtDate(hearing.scheduled_at),
          hearing.hearing_time || hearing.scheduled_time || null,
          hearing.court?.name,
          hearing.courtroom ? `CR ${hearing.courtroom}` : null,
          hearing.item_number ? `Item ${hearing.item_number}` : null,
        ]
          .filter(Boolean)
          .join(" · ")}
        action={
          <div className="flex flex-wrap gap-2">
            <StatusBadge status={hearing.status} />
            <StatusBadge status={hearing.preparation_status ?? "not_started"} />
            <Button
              size="sm"
              className="bg-accent-gold text-white hover:bg-accent-gold/90"
              onClick={() =>
                pdfExports.hearingSummary(Number(id)).catch((err: Error) => toast.error(err.message))
              }
            >
              PDF
            </Button>
            <Button variant="outline" asChild size="sm">
              <Link href="/my-legal-day">My Legal Day</Link>
            </Button>
          </div>
        }
      />

      <Tabs defaultValue={defaultTab}>
        <TabsList>
          <TabsTrigger value="overview">Overview</TabsTrigger>
          <TabsTrigger value="preparation">Prepare Hearing</TabsTrigger>
          <TabsTrigger value="outcome">Record Outcome</TabsTrigger>
        </TabsList>

        <TabsContent value="overview" className="mt-4 grid gap-4 sm:grid-cols-3">
          <Card>
            <CardHeader>
              <CardTitle className="text-sm">Matter</CardTitle>
            </CardHeader>
            <CardContent>
              {hearing.matter_id ? (
                <Link href={`/matters/${hearing.matter_id}`} className="text-sm hover:text-antique-gold">
                  {hearing.matter?.title ?? `Matter #${hearing.matter_id}`}
                </Link>
              ) : (
                <span className="text-sm text-muted">—</span>
              )}
            </CardContent>
          </Card>
          <Card>
            <CardHeader>
              <CardTitle className="text-sm">Court case</CardTitle>
            </CardHeader>
            <CardContent>
              {hearing.court_case_id && hearing.matter_id ? (
                <Link
                  href={`/matters/${hearing.matter_id}/cases/${hearing.court_case_id}`}
                  className="text-sm hover:text-antique-gold"
                >
                  {hearing.court_case?.case_number ?? `Case #${hearing.court_case_id}`}
                </Link>
              ) : (
                <span className="text-sm text-muted">—</span>
              )}
            </CardContent>
          </Card>
          <Card>
            <CardHeader>
              <CardTitle className="text-sm">Advocate</CardTitle>
            </CardHeader>
            <CardContent className="text-sm">{hearing.assigned_advocate?.name ?? "—"}</CardContent>
          </Card>
        </TabsContent>

        <TabsContent value="preparation" className="mt-4">
          <HearingPreparationPanel hearingId={id} />
        </TabsContent>

        <TabsContent value="outcome" className="mt-4">
          <Card>
            <CardHeader>
              <CardTitle className="text-base">Record hearing outcome</CardTitle>
            </CardHeader>
            <CardContent className="space-y-4">
              <div className="space-y-2">
                <Label>Outcome</Label>
                <Input
                  value={outcome}
                  onChange={(e) => setOutcome(e.target.value)}
                  placeholder="Adjourned / Arguments heard / Disposed…"
                />
              </div>
              <div className="space-y-2">
                <Label>Proceedings summary</Label>
                <Textarea rows={4} value={summary} onChange={(e) => setSummary(e.target.value)} />
              </div>
              <div className="space-y-2">
                <Label>Next hearing date (creates a new hearing record)</Label>
                <Input type="date" value={nextDate} onChange={(e) => setNextDate(e.target.value)} />
                {nextDate ? (
                  <label className="flex items-center gap-2 text-sm text-muted">
                    <Checkbox checked={confirmNext} onCheckedChange={(v) => setConfirmNext(v === true)} />
                    I confirm this next date (required — never auto-confirmed)
                  </label>
                ) : null}
              </div>
              <div className="space-y-2">
                <Label>Follow-up task</Label>
                <Input value={followUp} onChange={(e) => setFollowUp(e.target.value)} placeholder="Optional" />
              </div>
              <div className="space-y-2">
                <Label>Hearing fee amount (optional — no auto-invoice)</Label>
                <Input value={feeAmount} onChange={(e) => setFeeAmount(e.target.value)} placeholder="e.g. 5000" />
              </div>
              {hearing.available_actions?.includes("complete") ? (
                <Button
                  className="bg-antique-gold text-white hover:bg-hover-gold"
                  disabled={!outcome.trim() || completeMutation.isPending || (!!nextDate && !confirmNext)}
                  onClick={() => completeMutation.mutate()}
                >
                  {completeMutation.isPending ? "Saving…" : "Save outcome"}
                </Button>
              ) : (
                <p className="text-sm text-muted">This hearing can no longer be completed from the UI.</p>
              )}
            </CardContent>
          </Card>
        </TabsContent>
      </Tabs>
    </div>
  );
}

export default function HearingDetailPage() {
  return (
    <Suspense fallback={<LoadingSkeleton rows={6} />}>
      <HearingDetailInner />
    </Suspense>
  );
}
