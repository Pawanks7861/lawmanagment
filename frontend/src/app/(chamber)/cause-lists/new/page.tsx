"use client";

import { useMutation, useQuery } from "@tanstack/react-query";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { useState } from "react";
import { toast } from "sonner";
import { PageHeader } from "@/components/layout/PageHeader";
import { CauseListImportStub } from "@/components/cause-lists/CauseListImportStub";
import { createCauseList } from "@/lib/api/cause-lists";
import { fetchCourts } from "@/lib/api/courts";
import { ApiError } from "@/lib/api/client";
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

export default function NewCauseListPage() {
  const router = useRouter();
  const [listDate, setListDate] = useState("");
  const [courtId, setCourtId] = useState("");
  const [caseNumber, setCaseNumber] = useState("");
  const [parties, setParties] = useState("");
  const [itemNumber, setItemNumber] = useState("");
  const [bench, setBench] = useState("");

  const { data: courtsData } = useQuery({
    queryKey: ["courts", "new-cause-list"],
    queryFn: () => fetchCourts({ per_page: 100 }),
  });

  const mutation = useMutation({
    mutationFn: () =>
      createCauseList({
        list_date: listDate,
        court_id: courtId ? Number(courtId) : null,
        case_number: caseNumber,
        party_names: parties,
        item_number: itemNumber,
        bench,
        source: "manual",
      }),
    onSuccess: () => {
      toast.success("Cause list entry added");
      router.push("/cause-lists");
    },
    onError: (error) => {
      if (error instanceof ApiError) toast.error(error.message);
      else toast.error("Could not save entry");
    },
  });

  const courts = courtsData?.data ?? [];

  return (
    <div className="max-w-3xl space-y-8">
      <PageHeader
        title="New cause list entry"
        description="Manual entry is labeled Manual in the register."
        action={
          <Button variant="outline" asChild>
            <Link href="/cause-lists">Back</Link>
          </Button>
        }
      />

      <form
        onSubmit={(e) => {
          e.preventDefault();
          if (!listDate) {
            toast.error("List date is required");
            return;
          }
          mutation.mutate();
        }}
        className="space-y-4 rounded-lg border border-border bg-card p-6"
      >
        <div className="grid gap-4 sm:grid-cols-2">
          <div className="space-y-2">
            <Label>List date</Label>
            <Input
              type="date"
              required
              value={listDate}
              onChange={(e) => setListDate(e.target.value)}
            />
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
        </div>
        <div className="grid gap-4 sm:grid-cols-2">
          <div className="space-y-2">
            <Label>Item number</Label>
            <Input value={itemNumber} onChange={(e) => setItemNumber(e.target.value)} />
          </div>
          <div className="space-y-2">
            <Label>Case number</Label>
            <Input value={caseNumber} onChange={(e) => setCaseNumber(e.target.value)} />
          </div>
        </div>
        <div className="space-y-2">
          <Label>Party names</Label>
          <Input value={parties} onChange={(e) => setParties(e.target.value)} />
        </div>
        <div className="space-y-2">
          <Label>Bench</Label>
          <Input value={bench} onChange={(e) => setBench(e.target.value)} />
        </div>
        <Button type="submit" disabled={mutation.isPending}>
          {mutation.isPending ? "Saving…" : "Save manual entry"}
        </Button>
      </form>

      <CauseListImportStub courts={courts} />
    </div>
  );
}