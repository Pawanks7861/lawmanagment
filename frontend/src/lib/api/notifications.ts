import { apiClient } from "./client";
import { isNotFound } from "./response";
import type { NotificationItem, NotificationsPayload } from "@/types/api";

export { isNotFound as isNotificationsNotFound };

function parseNotificationPayload(
  payload: unknown
): { items: NotificationItem[]; unreadCount: number } {
  if (Array.isArray(payload)) {
    const unread = payload.filter((n) => !n.read_at).length;
    return { items: payload, unreadCount: unread };
  }

  if (payload && typeof payload === "object") {
    const obj = payload as NotificationsPayload & {
      data?: NotificationItem[] | NotificationsPayload;
    };

    if (Array.isArray(obj.data)) {
      const items = obj.data;
      const unreadCount =
        obj.unread_count ?? items.filter((n) => !n.read_at).length;
      return { items, unreadCount };
    }

    if (obj.data && typeof obj.data === "object" && "data" in obj.data) {
      const nested = obj.data as NotificationsPayload;
      const items = nested.data ?? [];
      const unreadCount =
        nested.unread_count ?? items.filter((n) => !n.read_at).length;
      return { items, unreadCount };
    }
  }

  return { items: [], unreadCount: 0 };
}

export async function fetchNotifications(): Promise<{
  items: NotificationItem[];
  unreadCount: number;
}> {
  try {
    const payload = await apiClient<unknown>("/api/v1/notifications");
    return parseNotificationPayload(payload);
  } catch (error) {
    if (isNotFound(error)) return { items: [], unreadCount: 0 };
    throw error;
  }
}

export async function fetchUnreadNotificationCount(): Promise<number> {
  const { unreadCount } = await fetchNotifications();
  return unreadCount;
}

export async function markNotificationRead(id: number | string): Promise<void> {
  try {
    await apiClient(`/api/v1/notifications/${id}/read`, { method: "POST" });
  } catch (error) {
    if (isNotFound(error)) return;
    throw error;
  }
}

export async function markAllNotificationsRead(): Promise<void> {
  try {
    await apiClient("/api/v1/notifications/mark-all-read", { method: "POST" });
  } catch (error) {
    if (isNotFound(error)) return;
    throw error;
  }
}