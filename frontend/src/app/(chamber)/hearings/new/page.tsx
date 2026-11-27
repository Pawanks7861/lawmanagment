"use client";

import { useMutation } from "@tanstack/react-query";
import Link from "next/link";
import { useRouter, useSearchParams } from "next/navigation";
import { useState } from "react";
import { toast } from "sonner";
import { PageHeader } from "@/components/layout/PageHeader";
import { MatterSelector } from "@/components/shared/MatterSelector";
import { createHearing } from "@/lib/api/hearings";
import { fetchCourts } from "@/lib/api/courts";
import { useQuery } from "@tanstack/react-query";
import { ApiError } from "@/lib/api/client";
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
import type { HearingInput } from "@/types/api";

export default function NewHearingPage() {
  const router = useRouter();
  const searchParams = useSearchParams();
  const [matterId, setMatterId] = useState<number | null>(() => {
    const raw = searchParams.get("matter_id");
    if (!raw) return null;
    const parsed = Number(raw);
    return Number.isFinite(parsed) ? parsed : null;
  });
  const [courtId, setCourtId] = useState<string>("");
  const [title, setTitle] = useState("");
  const [date, setDate] = useState("");
  const [time, setTime] = useState("");
  const [notes, setNotes] = useState("");
  const [caseId, setCaseId] = useState(() => searchParams.get("court_case_id") ?? "");

  const { data: courtsData } = useQuery({
    queryKey: ["courts", "new-hearing"],
    queryFn: () => fetchCourts({ per_page: 100 }),
  });

  const mutation = useMutation({
    mutationFn: (input: HearingInput) => createHearing(input),
    onSuccess: (hearing) => {
      toast.success("Hearing scheduled");
      router.push(`/hearings/${hearing.id}`);
    },
    onError: (error) => {
      if (error instanceof ApiError) toast.error(error.message);
      else toast.error("Could not create hearing");
    },
  });

  const submit = (e: React.FormEvent) => {
    e.preventDefault();
    if (!matterId || !date) {
      toast.error("Matter and date are required");
      return;
    }
    mutation.mutate({
      matter_id: matterId,
      court_id: courtId ? Number(courtId) : null,
      court_case_id: caseId ? Number(caseId) : null,
      title: title || "Hearing",
      scheduled_at: date,
      scheduled_time: time || null,
      notes: notes || null,
      status: "scheduled",
    });
  };

  const courts = courtsData?.data ?? [];

  return (
    <div className="max-w-2xl space-y-6">
      <PageHeader
        title="Schedule hearing"
        description="Link a matter, optional court case, date, and bench."
        action={
          <Button variant="outline" asChild>
            <Link href="/hearings">Cancel</Link>
          </Button>
        }
      />

      <form
        onSubmit={submit}
        className="space-y-5 rounded-lg border border-border bg-card p-6"
      >
        <div className="space-y-2">
          <Label>Matter</Label>
          <MatterSelector value={matterId} onChange={(id) => setMatterId(id)} />
        </div>
        <div className="space-y-2">
          <Label>Court case ID (optional)</Label>
          <Input
            value={caseId}
            onChange={(e) => setCaseId(e.target.value)}
            placeholder="Link to existing case record"
          />
        </div>
        <div className="space-y-2">
          <Label>Title</Label>
          <Input
            value={title}
            onChange={(e) => setTitle(e.target.value)}
            placeholder="e.g. Arguments / Final hearing"
          />
        </div>
        <div className="grid gap-4 sm:grid-cols-2">
          <div className="space-y-2">
            <Label>Date</Label>
            <Input
              type="date"
              required
              value={date}
              onChange={(e) => setDate(e.target.value)}
            />
          </div>
          <div className="space-y-2">
            <Label>Time (optional)</Label>
            <Input
              type="time"
              value={time}
              onChange={(e) => setTime(e.target.value)}
            />
          </div>
        </div>
        <div className="space-y-2">
          <Label>Court</Label>
          <Select value={courtId} onValueChange={setCourtId}>
            <SelectTrigger>
              <SelectValue placeholder="Select court" />
            </SelectTrigger>
            <SelectContent>
              {courts.map((c) => (
                <SelectItem key={c.id} value={String(c.id)}>
                  {c.name}
                </SelectItem>
              ))}
            </SelectContent>
          </Select>
        </div>
        <div className="space-y-2">
          <Label>Notes</Label>
          <Textarea
            value={notes}
            onChange={(e) => setNotes(e.target.value)}
            rows={3}
          />
        </div>
        <Button type="submit" disabled={mutation.isPending}>
          {mutation.isPending ? "Saving…" : "Create hearing"}
        </Button>
      </form>
    </div>
  );
}