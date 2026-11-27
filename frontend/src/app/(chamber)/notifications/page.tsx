"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { format, parseISO, isValid } from "date-fns";
import { toast } from "sonner";
import { PageHeader } from "@/components/layout/PageHeader";
import { EmptyState } from "@/components/shared/EmptyState";
import {
  fetchNotifications,
  markAllNotificationsRead,
  markNotificationRead,
  isNotificationsNotFound,
} from "@/lib/api/notifications";
import { ApiError } from "@/lib/api/client";
import { Button } from "@/components/ui/button";
import { Badge } from "@/components/ui/badge";
import { cn } from "@/lib/utils";
import Link from "next/link";

function fmtWhen(value: string) {
  try {
    const d = parseISO(value);
    return isValid(d) ? format(d, "dd MMM yyyy · HH:mm") : value;
  } catch {
    return value;
  }
}

export default function NotificationsPage() {
  const queryClient = useQueryClient();

  const { data, isLoading, error, isError } = useQuery({
    queryKey: ["notifications"],
    queryFn: fetchNotifications,
    retry: (count, err) => !(err instanceof ApiError && err.status === 401) && count < 1,
  });

  const markAll = useMutation({
    mutationFn: markAllNotificationsRead,
    onSuccess: () => {
      toast.success("All marked as read");
      queryClient.invalidateQueries({ queryKey: ["notifications"] });
      queryClient.invalidateQueries({ queryKey: ["notifications-unread"] });
    },
    onError: (error) => {
      toast.error(error instanceof ApiError ? error.message : "Could not mark all as read");
    },
  });

  const markOne = useMutation({
    mutationFn: (id: number) => markNotificationRead(id),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["notifications"] });
      queryClient.invalidateQueries({ queryKey: ["notifications-unread"] });
    },
  });

  const items = data?.items ?? [];
  const unread = data?.unreadCount ?? 0;

  return (
    <div className="space-y-6">
      <PageHeader
        title="Notifications"
        description="Hearings, tasks, and chamber alerts."
        action={
          <Button
            type="button"
            variant="outline"
            disabled={unread === 0 || markAll.isPending}
            onClick={() => markAll.mutate()}
          >
            Mark all read
          </Button>
        }
      />

      {isError && !isNotificationsNotFound(error) ? (
        <Badge variant="warning">Could not load notifications.</Badge>
      ) : null}

      {unread > 0 ? (
        <Badge variant="warning" className="font-normal">
          {unread} unread
        </Badge>
      ) : null}

      {isLoading ? (
        <p className="text-sm text-muted">Loading inbox…</p>
      ) : items.length === 0 ? (
        <EmptyState
          title="Inbox clear"
          description="New alerts will appear here when the API sends them."
        />
      ) : (
        <ul className="divide-y divide-border rounded-lg border border-border bg-card">
          {items.map((n) => {
            const unreadItem = !n.read_at;
            const body = (
              <div
                className={cn(
                  "flex flex-col gap-1 px-4 py-4 sm:flex-row sm:items-start sm:justify-between",
                  unreadItem && "bg-warm-secondary/40"
                )}
              >
                <div>
                  <p className="font-medium text-heading">{n.title}</p>
                  {n.body ? (
                    <p className="mt-1 text-sm text-muted">{n.body}</p>
                  ) : null}
                  <p className="mt-2 text-xs text-muted">{fmtWhen(n.created_at)}</p>
                </div>
                <div className="flex items-center gap-2 shrink-0">
                  {unreadItem ? (
                    <>
                      <Badge variant="secondary" className="text-xs">
                        Unread
                      </Badge>
                      <Button
                        type="button"
                        size="sm"
                        variant="ghost"
                        onClick={() => markOne.mutate(n.id)}
                      >
                        Mark read
                      </Button>
                    </>
                  ) : (
                    <span className="text-xs text-muted">Read</span>
                  )}
                </div>
              </div>
            );

            return (
              <li key={n.id}>
                {n.link ? (
                  <Link href={n.link} className="block hover:bg-warm-secondary/20">
                    {body}
                  </Link>
                ) : (
                  body
                )}
              </li>
            );
          })}
        </ul>
      )}
    </div>
  );
}