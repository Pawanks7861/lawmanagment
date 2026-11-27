"use client";

import { useMemo, useState } from "react";
import {
  Calendar,
  dateFnsLocalizer,
  type View,
  type Event as RbcEvent,
} from "react-big-calendar";
import { format, parse, startOfWeek, getDay } from "date-fns";
import { enUS } from "date-fns/locale";
import { useRouter } from "next/navigation";
import "react-big-calendar/lib/css/react-big-calendar.css";

const locales = { "en-US": enUS };

const localizer = dateFnsLocalizer({
  format,
  parse,
  startOfWeek,
  getDay,
  locales,
});

export interface HearingCalendarEvent extends RbcEvent {
  id: number;
  title: string;
  start: Date;
  end: Date;
}

interface HearingCalendarViewProps {
  events: HearingCalendarEvent[];
  onRangeChange?: (start: Date, end: Date) => void;
}

export function HearingCalendarView({
  events,
  onRangeChange,
}: HearingCalendarViewProps) {
  const router = useRouter();
  const [view, setView] = useState<View>("week");

  const eventStyleGetter = useMemo(
    () => () => ({
      style: {
        backgroundColor: "#B58A49",
        borderColor: "#9E753B",
        color: "#FAF8F5",
        borderRadius: "4px",
        fontSize: "12px",
      },
    }),
    []
  );

  return (
    <div className="hearing-calendar rounded-lg border border-border bg-card p-2 [&_.rbc-toolbar]:mb-4 [&_.rbc-toolbar_button]:rounded-md [&_.rbc-toolbar_button]:border [&_.rbc-toolbar_button]:border-border [&_.rbc-toolbar_button]:px-3 [&_.rbc-toolbar_button]:text-heading [&_.rbc-toolbar_button.rbc-active]:bg-warm-secondary [&_.rbc-header]:border-border [&_.rbc-header]:py-2 [&_.rbc-header]:text-sm [&_.rbc-header]:font-medium [&_.rbc-header]:text-muted [&_.rbc-today]:bg-warm-secondary/50 [&_.rbc-off-range-bg]:bg-page-bg [&_.rbc-month-view]:border-border [&_.rbc-time-view]:border-border">
      <Calendar
        localizer={localizer}
        events={events}
        startAccessor="start"
        endAccessor="end"
        view={view}
        onView={setView}
        views={["day", "week", "month"]}
        style={{ height: 640 }}
        eventPropGetter={eventStyleGetter}
        onSelectEvent={(event) => router.push(`/hearings/${event.id}`)}
        onRangeChange={(range) => {
          if (Array.isArray(range) && range.length >= 2) {
            onRangeChange?.(range[0], range[range.length - 1]);
            return;
          }
          if (range && !Array.isArray(range) && "start" in range && "end" in range) {
            onRangeChange?.(range.start, range.end);
          }
        }}
      />
    </div>
  );
}