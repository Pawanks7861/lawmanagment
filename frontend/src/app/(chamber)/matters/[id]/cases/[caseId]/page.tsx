"use client";

import Link from "next/link";
import { useParams } from "next/navigation";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { useState } from "react";
import { toast } from "sonner";
import { PageHeader } from "@/components/layout/PageHeader";
import { StatusBadge } from "@/components/shared/StatusBadge";
import { EmptyState } from "@/components/shared/EmptyState";
import { LoadingSkeleton } from "@/components/shared/LoadingSkeleton";
import {
  createCourtCaseParty,
  deleteCourtCaseParty,
  fetchCourtCase,
  fetchCourtCaseParties,
  updateCourtCase,
} from "@/lib/api/matters";
import { CourtCaseUpdatesPanel } from "@/components/court-cases/CourtCaseUpdatesPanel";
import { ApiError } from "@/lib/api/client";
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
import { Tabs, TabsContent, TabsList, TabsTrigger } from "@/components/ui/tabs";

export default function CourtCaseDetailPage() {
  const params = useParams();
  const matterId = params.id as string;
  const caseId = params.caseId as string;
  const queryClient = useQueryClient();
  const [editing, setEditing] = useState(false);
  const [title, setTitle] = useState("");
  const [status, setStatus] = useState("active");
  const [caseType, setCaseType] = useState("");
  const [cnr, setCnr] = useState("");
  const [partyName, setPartyName] = useState("");
  const [partySide, setPartySide] = useState("petitioner");
  const [opposingAdvocate, setOpposingAdvocate] = useState("");

  const { data, isLoading, error } = useQuery({
    queryKey: ["court-case", matterId, caseId],
    queryFn: () => fetchCourtCase(matterId, caseId),
    retry: (count, err) => !(err instanceof ApiError && err.status === 404) && count < 1,
  });

  const { data: parties } = useQuery({
    queryKey: ["court-case-parties", caseId],
    queryFn: () => fetchCourtCaseParties(caseId),
    enabled: !!data,
  });

  const saveMutation = useMutation({
    mutationFn: () =>
      updateCourtCase(caseId, {
        title: title || null,
        status,
        case_type: caseType || null,
        cnr_number: cnr || null,
      }),
    onSuccess: (updated) => {
      toast.success("Court case updated");
      queryClient.setQueryData(["court-case", matterId, caseId], updated);
      setEditing(false);
    },
    onError: (err: Error) => toast.error(err.message),
  });

  const addPartyMutation = useMutation({
    mutationFn: () =>
      createCourtCaseParty(caseId, {
        party_name: partyName,
        side: partySide,
        advocate_name: opposingAdvocate || undefined,
      }),
    onSuccess: () => {
      toast.success("Party added");
      setPartyName("");
      setOpposingAdvocate("");
      queryClient.invalidateQueries({ queryKey: ["court-case-parties", caseId] });
    },
    onError: (err: Error) => toast.error(err.message),
  });

  const removePartyMutation = useMutation({
    mutationFn: (partyRowId: number) => deleteCourtCaseParty(caseId, partyRowId),
    onSuccess: () => {
      toast.success("Party removed");
      queryClient.invalidateQueries({ queryKey: ["court-case-parties", caseId] });
    },
    onError: (err: Error) => toast.error(err.message),
  });

  if (isLoading) return <LoadingSkeleton rows={5} />;

  if (error instanceof ApiError && error.status === 404) {
    return (
      <EmptyState
        title="Court case not found"
        description="The case record is missing or you do not have access."
        action={
          <Button asChild variant="outline">
            <Link href={`/matters/${matterId}`}>Back to matter</Link>
          </Button>
        }
      />
    );
  }

  if (!data) return null;

  return (
    <div className="space-y-6">
      <PageHeader
        title={data.title || data.case_number}
        description={[
          data.case_number,
          data.matter?.client?.name,
          data.court?.name,
          data.next_hearing?.scheduled_at
            ? `Next hearing ${new Date(data.next_hearing.scheduled_at).toLocaleString("en-IN")}`
            : null,
        ]
          .filter(Boolean)
          .join(" · ")}
        action={
          <div className="flex flex-wrap items-center gap-2">
            <StatusBadge status={data.status} />
            <Button
              size="sm"
              variant="outline"
              onClick={() => {
                setTitle(data.title ?? "");
                setStatus(data.status);
                setCaseType(data.case_type ?? "");
                setCnr(data.cnr_number ?? "");
                setEditing((v) => !v);
              }}
            >
              {editing ? "Cancel edit" : "Edit case"}
            </Button>
            <Button asChild size="sm" className="bg-antique-gold text-white hover:bg-hover-gold">
              <Link href={`/hearings/new?matter_id=${matterId}&court_case_id=${caseId}`}>
                Add hearing
              </Link>
            </Button>
            <Button asChild size="sm" variant="outline">
              <Link href={`/documents?matter_id=${matterId}`}>Documents</Link>
            </Button>
            <Button asChild size="sm" variant="outline">
              <Link href={`/tasks/new?matter_id=${matterId}`}>Create task</Link>
            </Button>
            <Button asChild variant="outline" size="sm">
              <Link href={`/matters/${matterId}`}>View matter</Link>
            </Button>
            <Button asChild variant="outline" size="sm">
              <Link href="/matters/court-cases">All court cases</Link>
            </Button>
          </div>
        }
      />

      {editing ? (
        <Card>
          <CardHeader>
            <CardTitle className="text-base">Edit case</CardTitle>
          </CardHeader>
          <CardContent className="grid gap-4 sm:grid-cols-2">
            <div className="space-y-2 sm:col-span-2">
              <Label>Title</Label>
              <Input value={title} onChange={(e) => setTitle(e.target.value)} />
            </div>
            <div className="space-y-2">
              <Label>CNR</Label>
              <Input value={cnr} onChange={(e) => setCnr(e.target.value)} />
            </div>
            <div className="space-y-2">
              <Label>Case type</Label>
              <Input value={caseType} onChange={(e) => setCaseType(e.target.value)} />
            </div>
            <div className="space-y-2">
              <Label>Status</Label>
              <Select value={status} onValueChange={setStatus}>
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
            <div className="sm:col-span-2">
              <Button
                className="bg-antique-gold text-white hover:bg-hover-gold"
                disabled={saveMutation.isPending}
                onClick={() => saveMutation.mutate()}
              >
                {saveMutation.isPending ? "Saving…" : "Save changes"}
              </Button>
            </div>
          </CardContent>
        </Card>
      ) : null}

      <div className="grid gap-4 lg:grid-cols-2">
        <Card>
          <CardHeader>
            <CardTitle className="text-base">Case details</CardTitle>
          </CardHeader>
          <CardContent className="grid gap-4 text-sm sm:grid-cols-2">
            <div>
              <p className="text-muted">Case number</p>
              <p className="font-medium text-heading">{data.case_number}</p>
            </div>
            <div>
              <p className="text-muted">CNR</p>
              <p className="font-medium text-heading">{data.cnr_number ?? "—"}</p>
            </div>
            <div>
              <p className="text-muted">Type</p>
              <p className="font-medium text-heading">{data.case_type ?? "—"}</p>
            </div>
            <div>
              <p className="text-muted">Filing date</p>
              <p className="font-medium text-heading">{data.filing_date ?? "—"}</p>
            </div>
            <div>
              <p className="text-muted">Court</p>
              <p className="font-medium text-heading">{data.court?.name ?? "—"}</p>
            </div>
            <div>
              <p className="text-muted">Court location</p>
              <p className="font-medium text-heading">
                {[data.court?.city, data.court?.state].filter(Boolean).join(", ") || "—"}
              </p>
            </div>
          </CardContent>
        </Card>

        <Card>
          <CardHeader>
            <CardTitle className="text-base">Linked matter</CardTitle>
          </CardHeader>
          <CardContent className="space-y-3 text-sm">
            <div>
              <p className="text-muted">Matter</p>
              <p className="font-medium text-heading">
                {data.matter
                  ? `${data.matter.matter_number} · ${data.matter.title}`
                  : "—"}
              </p>
            </div>
            <div>
              <p className="text-muted">Client</p>
              <p className="font-medium text-heading">{data.matter?.client?.name ?? "—"}</p>
            </div>
            <div>
              <p className="text-muted">Assigned advocate</p>
              <p className="font-medium text-heading">
                {data.matter?.assigned_advocate?.name ?? "—"}
              </p>
            </div>
            <div>
              <p className="text-muted">Next hearing</p>
              <p className="font-medium text-heading">
                {data.next_hearing?.scheduled_at
                  ? new Date(data.next_hearing.scheduled_at).toLocaleString("en-IN")
                  : "None scheduled"}
              </p>
            </div>
            <Button asChild size="sm" variant="outline">
              <Link href={`/matters/${matterId}?tab=parties`}>Matter parties & team</Link>
            </Button>
          </CardContent>
        </Card>
      </div>

      <Tabs defaultValue="parties">
        <TabsList>
          <TabsTrigger value="parties">Parties</TabsTrigger>
          <TabsTrigger value="updates">Court Updates</TabsTrigger>
        </TabsList>
        <TabsContent value="parties" className="mt-4">
          <Card>
            <CardHeader>
              <CardTitle className="text-base">Case parties</CardTitle>
            </CardHeader>
            <CardContent className="space-y-4">
              {(parties ?? []).length ? (
                <ul className="divide-y divide-border text-sm">
                  {(parties ?? []).map((party) => (
                    <li key={party.id} className="flex items-start justify-between gap-3 py-3">
                      <div>
                        <p className="font-medium text-heading">
                          {party.party?.name ?? party.party_name ?? "Unnamed"}
                        </p>
                        <p className="text-xs text-muted capitalize">
                          {[party.side, party.advocate_name ? `Opp. adv. ${party.advocate_name}` : null]
                            .filter(Boolean)
                            .join(" · ")}
                        </p>
                      </div>
                      <Button
                        size="sm"
                        variant="outline"
                        disabled={removePartyMutation.isPending}
                        onClick={() => removePartyMutation.mutate(party.id)}
                      >
                        Remove
                      </Button>
                    </li>
                  ))}
                </ul>
              ) : (
                <EmptyState
                  title="No parties on this case"
                  description="Add petitioners, respondents or opposing advocates for this proceeding."
                />
              )}

              <div className="grid gap-3 rounded-md border border-border p-3 sm:grid-cols-4">
                <div className="space-y-2 sm:col-span-2">
                  <Label>Party name</Label>
                  <Input value={partyName} onChange={(e) => setPartyName(e.target.value)} />
                </div>
                <div className="space-y-2">
                  <Label>Role</Label>
                  <Select value={partySide} onValueChange={setPartySide}>
                    <SelectTrigger>
                      <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                      <SelectItem value="petitioner">Petitioner / Applicant</SelectItem>
                      <SelectItem value="respondent">Respondent / Defendant</SelectItem>
                      <SelectItem value="complainant">Complainant</SelectItem>
                      <SelectItem value="accused">Accused</SelectItem>
                      <SelectItem value="intervenor">Other related party</SelectItem>
                    </SelectContent>
                  </Select>
                </div>
                <div className="space-y-2">
                  <Label>Opposing advocate</Label>
                  <Input
                    value={opposingAdvocate}
                    onChange={(e) => setOpposingAdvocate(e.target.value)}
                    placeholder="Optional"
                  />
                </div>
                <div className="sm:col-span-4">
                  <Button
                    className="bg-antique-gold text-white hover:bg-hover-gold"
                    disabled={!partyName.trim() || addPartyMutation.isPending}
                    onClick={() => addPartyMutation.mutate()}
                  >
                    Add party
                  </Button>
                </div>
              </div>
            </CardContent>
          </Card>
        </TabsContent>
        <TabsContent value="updates" className="mt-4">
          <CourtCaseUpdatesPanel
            caseId={Number(caseId)}
            caseNumber={data.case_number}
            cnrNumber={data.cnr_number}
          />
        </TabsContent>
      </Tabs>
    </div>
  );
}
