"use client";

import { useQuery } from "@tanstack/react-query";
import Link from "next/link";
import { useMemo, useState } from "react";
import { format, parseISO, addHours, startOfMonth, endOfMonth } from "date-fns";
import { List, ArrowLeft } from "lucide-react";
import { PageHeader } from "@/components/layout/PageHeader";
import {
  HearingCalendarView,
  type HearingCalendarEvent,
} from "@/components/hearings/HearingCalendarView";
import { fetchCalendarHearings } from "@/lib/api/calendar";
import { fetchCourts } from "@/lib/api/courts";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Badge } from "@/components/ui/badge";
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from "@/components/ui/select";
import { ApiError } from "@/lib/api/client";

export default function HearingsCalendarPage() {
  const [range, setRange] = useState({
    start: startOfMonth(new Date()),
    end: endOfMonth(new Date()),
  });
  const [courtId, setCourtId] = useState("all");
  const [advocateId, setAdvocateId] = useState("");

  const { data: courtsData } = useQuery({
    queryKey: ["courts", "calendar"],
    queryFn: () => fetchCourts({ per_page: 100 }),
  });

  const { data: eventsRaw, isLoading, isError } = useQuery({
    queryKey: [
      "calendar-hearings",
      range.start.toISOString(),
      range.end.toISOString(),
      courtId,
      advocateId,
    ],
    queryFn: () =>
      fetchCalendarHearings({
        start: format(range.start, "yyyy-MM-dd"),
        end: format(range.end, "yyyy-MM-dd"),
        court_id: courtId !== "all" ? courtId : undefined,
        advocate_id: advocateId || undefined,
      }),
    retry: (count, err) => !(err instanceof ApiError && err.status === 401) && count < 1,
  });

  const events: HearingCalendarEvent[] = useMemo(() => {
    return (eventsRaw ?? []).map((ev) => {
      const start = parseISO(ev.start);
      const end = ev.end ? parseISO(ev.end) : addHours(start, 1);
      return {
        id: ev.id,
        title: ev.title,
        start,
        end,
      };
    });
  }, [eventsRaw]);

  const onRangeChange = (start: Date, end: Date) => {
    setRange({ start, end });
  };

  const courts = courtsData?.data ?? [];

  return (
    <div className="space-y-6">
      <PageHeader
        title="Hearings calendar"
        description="Day, week, and month views across your chamber roster."
        action={
          <div className="flex gap-2">
            <Button variant="outline" asChild>
              <Link href="/hearings">
                <List className="h-4 w-4" />
                List view
              </Link>
            </Button>
            <Button variant="outline" asChild>
              <Link href="/hearings">
                <ArrowLeft className="h-4 w-4" />
                Back
              </Link>
            </Button>
          </div>
        }
      />

      {isError ? (
        <Badge variant="warning">Calendar API unavailable — empty view shown.</Badge>
      ) : null}

      <div className="flex flex-wrap gap-3 rounded-lg border border-border bg-card p-4">
        <span className="text-sm text-muted self-center">Filters</span>
        <Select value={courtId} onValueChange={setCourtId}>
          <SelectTrigger className="w-[200px] bg-card">
            <SelectValue placeholder="Court" />
          </SelectTrigger>
          <SelectContent>
            <SelectItem value="all">All courts</SelectItem>
            {courts.map((c) => (
              <SelectItem key={c.id} value={String(c.id)}>
                {c.name}
              </SelectItem>
            ))}
          </SelectContent>
        </Select>
        <Input
          placeholder="Advocate user id"
          value={advocateId}
          onChange={(e) => setAdvocateId(e.target.value)}
          className="w-[160px] bg-warm-secondary/30"
        />
      </div>

      {isLoading ? (
        <p className="text-sm text-muted">Loading calendar…</p>
      ) : (
        <HearingCalendarView events={events} onRangeChange={onRangeChange} />
      )}
    </div>
  );
}