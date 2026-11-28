"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { useState } from "react";
import { toast } from "sonner";
import { EmptyState } from "@/components/shared/EmptyState";
import { LoadingSkeleton } from "@/components/shared/LoadingSkeleton";
import {
  createCourtOrder,
  createMatterAssignment,
  deleteMatterAssignment,
  fetchCourtOrders,
  fetchMatterAssignments,
} from "@/lib/api/matter-ops";
import { fetchTeamMembers } from "@/lib/api/team";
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
import { Textarea } from "@/components/ui/textarea";
import type { Matter } from "@/types/api";

export function MatterPartiesTab({ matter }: { matter: Matter }) {
  const parties = matter.matter_parties ?? [];

  return (
    <Card>
      <CardHeader>
        <CardTitle className="text-base">Parties</CardTitle>
      </CardHeader>
      <CardContent>
        {parties.length ? (
          <ul className="divide-y divide-border text-sm">
            {parties.map((row) => (
              <li key={row.id} className="flex items-start justify-between gap-3 py-3">
                <div>
                  <p className="font-medium text-heading">{row.party?.name ?? "Unnamed party"}</p>
                  <p className="text-xs text-muted capitalize">
                    {[row.side, row.party?.party_type, row.party?.mobile, row.party?.email]
                      .filter(Boolean)
                      .join(" · ") || "—"}
                  </p>
                </div>
              </li>
            ))}
          </ul>
        ) : (
          <EmptyState
            title="No parties recorded"
            description="Parties can be added when creating a matter. Edit the matter to capture petitioner/respondent details."
          />
        )}
      </CardContent>
    </Card>
  );
}

export function MatterTimelineTab({ matter }: { matter: Matter }) {
  const events = [...(matter.events ?? [])].sort((a, b) => {
    const left = a.occurred_at ? new Date(a.occurred_at).getTime() : 0;
    const right = b.occurred_at ? new Date(b.occurred_at).getTime() : 0;
    return right - left;
  });

  return (
    <Card>
      <CardHeader>
        <CardTitle className="text-base">Case timeline</CardTitle>
      </CardHeader>
      <CardContent>
        {events.length ? (
          <ol className="relative space-y-4 border-l border-border pl-4">
            {events.map((event) => (
              <li key={event.id} className="text-sm">
                <span className="absolute -left-1.5 mt-1.5 h-3 w-3 rounded-full bg-antique-gold" />
                <p className="font-medium text-heading">{event.title ?? event.event_type}</p>
                <p className="text-xs text-muted">
                  {event.occurred_at
                    ? new Date(event.occurred_at).toLocaleString("en-IN")
                    : "—"}
                  {event.creator?.name ? ` · ${event.creator.name}` : ""}
                </p>
                {event.description ? (
                  <p className="mt-1 text-body">{event.description}</p>
                ) : null}
              </li>
            ))}
          </ol>
        ) : (
          <EmptyState
            title="No timeline events yet"
            description="Matter creation, assignments, hearings and document activity will appear here."
          />
        )}
      </CardContent>
    </Card>
  );
}

export function MatterTeamTab({ matterId }: { matterId: number }) {
  const queryClient = useQueryClient();
  const [userId, setUserId] = useState<string>("");
  const [role, setRole] = useState("junior_advocate");

  const { data: assignments, isLoading } = useQuery({
    queryKey: ["matter-assignments", matterId],
    queryFn: () => fetchMatterAssignments(matterId),
  });

  const { data: members } = useQuery({
    queryKey: ["team-members"],
    queryFn: fetchTeamMembers,
  });

  const addMutation = useMutation({
    mutationFn: () =>
      createMatterAssignment(matterId, {
        user_id: Number(userId),
        role,
      }),
    onSuccess: () => {
      toast.success("Team member assigned");
      setUserId("");
      queryClient.invalidateQueries({ queryKey: ["matter-assignments", matterId] });
      queryClient.invalidateQueries({ queryKey: ["matter", String(matterId)] });
    },
    onError: (err: Error) => toast.error(err.message),
  });

  const removeMutation = useMutation({
    mutationFn: (assignmentId: number) => deleteMatterAssignment(matterId, assignmentId),
    onSuccess: () => {
      toast.success("Assignment removed");
      queryClient.invalidateQueries({ queryKey: ["matter-assignments", matterId] });
      queryClient.invalidateQueries({ queryKey: ["matter", String(matterId)] });
    },
    onError: (err: Error) => toast.error(err.message),
  });

  if (isLoading) return <LoadingSkeleton rows={4} />;

  return (
    <Card>
      <CardHeader>
        <CardTitle className="text-base">Assigned team</CardTitle>
      </CardHeader>
      <CardContent className="space-y-4">
        <ul className="divide-y divide-border text-sm">
          {(assignments ?? []).map((row) => (
            <li key={row.id} className="flex items-center justify-between gap-3 py-3">
              <div>
                <p className="font-medium text-heading">{row.user?.name ?? `User #${row.user_id}`}</p>
                <p className="text-xs text-muted capitalize">
                  {(row.role ?? "member").replaceAll("_", " ")}
                  {row.assigned_at
                    ? ` · since ${new Date(row.assigned_at).toLocaleDateString("en-IN")}`
                    : ""}
                </p>
              </div>
              <Button
                size="sm"
                variant="outline"
                disabled={removeMutation.isPending}
                onClick={() => removeMutation.mutate(row.id)}
              >
                Remove
              </Button>
            </li>
          ))}
        </ul>

        <div className="grid gap-3 rounded-md border border-border p-3 sm:grid-cols-3">
          <div className="space-y-2 sm:col-span-1">
            <Label>Member</Label>
            <Select value={userId} onValueChange={setUserId}>
              <SelectTrigger>
                <SelectValue placeholder="Select user" />
              </SelectTrigger>
              <SelectContent>
                {(members ?? []).map((member) => (
                  <SelectItem key={member.user_id} value={String(member.user_id)}>
                    {member.name ?? `User ${member.user_id}`}
                  </SelectItem>
                ))}
              </SelectContent>
            </Select>
          </div>
          <div className="space-y-2">
            <Label>Role</Label>
            <Select value={role} onValueChange={setRole}>
              <SelectTrigger>
                <SelectValue />
              </SelectTrigger>
              <SelectContent>
                <SelectItem value="lead_advocate">Lead advocate</SelectItem>
                <SelectItem value="junior_advocate">Junior advocate</SelectItem>
                <SelectItem value="clerk">Clerk</SelectItem>
                <SelectItem value="researcher">Researcher</SelectItem>
              </SelectContent>
            </Select>
          </div>
          <div className="flex items-end">
            <Button
              className="w-full bg-antique-gold text-white hover:bg-hover-gold"
              disabled={!userId || addMutation.isPending}
              onClick={() => addMutation.mutate()}
            >
              Assign
            </Button>
          </div>
        </div>
      </CardContent>
    </Card>
  );
}

export function MatterOrdersTab({ matterId }: { matterId: number }) {
  const queryClient = useQueryClient();
  const [orderNumber, setOrderNumber] = useState("");
  const [orderDate, setOrderDate] = useState("");
  const [summary, setSummary] = useState("");
  const [file, setFile] = useState<File | null>(null);

  const { data, isLoading } = useQuery({
    queryKey: ["court-orders", matterId],
    queryFn: () => fetchCourtOrders({ matter_id: matterId }),
  });

  const uploadMutation = useMutation({
    mutationFn: () => {
      const form = new FormData();
      form.append("matter_id", String(matterId));
      if (orderNumber) form.append("order_number", orderNumber);
      if (orderDate) form.append("order_date", orderDate);
      if (summary) form.append("summary", summary);
      if (file) form.append("file", file);
      return createCourtOrder(form);
    },
    onSuccess: () => {
      toast.success("Court order recorded");
      setOrderNumber("");
      setOrderDate("");
      setSummary("");
      setFile(null);
      queryClient.invalidateQueries({ queryKey: ["court-orders", matterId] });
    },
    onError: (err: Error) => toast.error(err.message),
  });

  if (isLoading) return <LoadingSkeleton rows={4} />;

  return (
    <div className="space-y-4">
      <Card>
        <CardHeader>
          <CardTitle className="text-base">Court orders</CardTitle>
        </CardHeader>
        <CardContent>
          {(data?.data ?? []).length ? (
            <ul className="divide-y divide-border text-sm">
              {(data?.data ?? []).map((order) => (
                <li key={order.id} className="py-3">
                  <p className="font-medium text-heading">
                    {order.order_number || `Order #${order.id}`}
                  </p>
                  <p className="text-xs text-muted">
                    {[order.order_date, order.summary].filter(Boolean).join(" · ") || "No summary"}
                  </p>
                </li>
              ))}
            </ul>
          ) : (
            <EmptyState
              title="No court orders"
              description="Upload orders linked to this matter."
            />
          )}
        </CardContent>
      </Card>

      <Card>
        <CardHeader>
          <CardTitle className="text-base">Upload order</CardTitle>
        </CardHeader>
        <CardContent className="grid gap-3 sm:grid-cols-2">
          <div className="space-y-2">
            <Label>Order number</Label>
            <Input value={orderNumber} onChange={(e) => setOrderNumber(e.target.value)} />
          </div>
          <div className="space-y-2">
            <Label>Order date</Label>
            <Input type="date" value={orderDate} onChange={(e) => setOrderDate(e.target.value)} />
          </div>
          <div className="space-y-2 sm:col-span-2">
            <Label>Summary</Label>
            <Textarea value={summary} onChange={(e) => setSummary(e.target.value)} rows={3} />
          </div>
          <div className="space-y-2 sm:col-span-2">
            <Label>File (optional)</Label>
            <Input
              type="file"
              onChange={(e) => setFile(e.target.files?.[0] ?? null)}
            />
          </div>
          <div className="sm:col-span-2">
            <Button
              className="bg-antique-gold text-white hover:bg-hover-gold"
              disabled={uploadMutation.isPending}
              onClick={() => uploadMutation.mutate()}
            >
              {uploadMutation.isPending ? "Saving…" : "Save order"}
            </Button>
          </div>
        </CardContent>
      </Card>
    </div>
  );
}
