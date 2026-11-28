import { apiClient } from "./client";
import { buildQueryString } from "./query";
import { isNotFound, unwrapData } from "./response";
import type { CalendarHearingEvent, ListParams } from "@/types/api";

export async function fetchCalendarHearings(
  params: ListParams = {}
): Promise<CalendarHearingEvent[]> {
  const qs = buildQueryString(params);
  try {
    const payload = await apiClient<
      CalendarHearingEvent[] | { data: CalendarHearingEvent[] }
    >(`/api/v1/calendar/hearings${qs}`);
    const data = unwrapData(payload);
    return Array.isArray(data) ? data : [];
  } catch (error) {
    if (isNotFound(error)) return [];
    throw error;
  }
}