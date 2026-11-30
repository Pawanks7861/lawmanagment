"use client";

import {
  addMonths,
  eachDayOfInterval,
  endOfMonth,
  endOfWeek,
  format,
  isSameMonth,
  startOfMonth,
  startOfWeek,
  subMonths,
} from "date-fns";
import { ChevronLeft, ChevronRight } from "lucide-react";
import { useState } from "react";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { cn } from "@/lib/utils";

export function MyCalendar({ marks = [] }: { marks?: number[] }) {
  const [cursor, setCursor] = useState(new Date(2026, 10, 1));

  const monthStart = startOfMonth(cursor);
  const monthEnd = endOfMonth(cursor);
  const calStart = startOfWeek(monthStart, { weekStartsOn: 0 });
  const calEnd = endOfWeek(monthEnd, { weekStartsOn: 0 });
  const days = eachDayOfInterval({ start: calStart, end: calEnd });

  return (
    <Card className="h-full">
      <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-2">
        <CardTitle className="text-base">My Calendar</CardTitle>
        <div className="flex items-center gap-1">
          <Button
            variant="ghost"
            size="icon"
            className="h-8 w-8"
            onClick={() => setCursor(subMonths(cursor, 1))}
          >
            <ChevronLeft className="h-4 w-4" />
          </Button>
          <span className="min-w-[110px] text-center text-sm font-medium text-heading">
            {format(cursor, "MMM yyyy")}
          </span>
          <Button
            variant="ghost"
            size="icon"
            className="h-8 w-8"
            onClick={() => setCursor(addMonths(cursor, 1))}
          >
            <ChevronRight className="h-4 w-4" />
          </Button>
        </div>
      </CardHeader>
      <CardContent>
        <div className="mb-2 grid grid-cols-7 text-center text-[10px] font-medium uppercase text-muted">
          {["Su", "Mo", "Tu", "We", "Th", "Fr", "Sa"].map((d) => (
            <span key={d}>{d}</span>
          ))}
        </div>
        <div className="grid grid-cols-7 gap-1">
          {days.map((day) => {
            const inMonth = isSameMonth(day, cursor);
            const dayNum = Number(format(day, "d"));
            const marked = marks.includes(dayNum) && inMonth;
            const isToday = format(day, "yyyy-MM-dd") === "2026-11-21";
            return (
              <button
                key={day.toISOString()}
                type="button"
                className={cn(
                  "flex h-8 w-full items-center justify-center rounded-md text-xs",
                  !inMonth && "text-muted/40",
                  inMonth && "text-body hover:bg-warm-secondary",
                  marked &&
                    inMonth &&
                    "bg-antique-gold/15 font-semibold text-antique-gold ring-1 ring-antique-gold/30",
                  isToday && "bg-sidebar text-white font-semibold"
                )}
              >
                {format(day, "d")}
              </button>
            );
          })}
        </div>
      </CardContent>
    </Card>
  );
}