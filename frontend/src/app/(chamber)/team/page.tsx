"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { useState } from "react";
import { toast } from "sonner";
import { PageHeader } from "@/components/layout/PageHeader";
import { ClientSelector } from "@/components/shared/ClientSelector";
import { MatterSelector } from "@/components/shared/MatterSelector";
import { EmptyState } from "@/components/shared/EmptyState";
import { createInvitation, fetchInvitations, fetchTeamMembers } from "@/lib/api/team";
import { assignUserRoles, fetchChamberRoles } from "@/lib/api/roles";
import { ApiError } from "@/lib/api/client";
import type { ChamberTeamMember } from "@/types/api";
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

export default function TeamPage() {
  const queryClient = useQueryClient();
  const [email, setEmail] = useState("");
  const [clientId, setClientId] = useState<number | null>(null);
  const [matterId, setMatterId] = useState<number | null>(null);
  const [roleDrafts, setRoleDrafts] = useState<Record<number, string>>({});

  const { data: team } = useQuery({
    queryKey: ["team-members"],
    queryFn: fetchTeamMembers,
  });

  const { data: roles } = useQuery({
    queryKey: ["roles", "list"],
    queryFn: fetchChamberRoles,
  });

  const { data: invitations } = useQuery({
    queryKey: ["invitations"],
    queryFn: fetchInvitations,
  });

  const inviteMutation = useMutation({
    mutationFn: () => {
      if (!email || !clientId || !matterId) throw new Error("Email, client, and matter required");
      return createInvitation({ email, client_id: clientId, matter_ids: [matterId] });
    },
    onSuccess: () => {
      toast.success("Invitation sent");
      queryClient.invalidateQueries({ queryKey: ["invitations"] });
      setEmail("");
    },
    onError: (err: Error) => toast.error(err.message),
  });

  const assignMutation = useMutation({
    mutationFn: ({ userId, role }: { userId: number; role: string }) =>
      assignUserRoles(userId, [role]),
    onSuccess: () => {
      toast.success("Role updated");
      queryClient.invalidateQueries({ queryKey: ["team-members"] });
    },
    onError: (err: Error) => toast.error(err.message),
  });

  const members: ChamberTeamMember[] = team ?? [];

  return (
    <div className="space-y-6">
      <PageHeader title="Team / chamber" description="Advocates, clerks, and client portal invitations." />

      <Card>
        <CardHeader>
          <CardTitle className="text-base">Chamber members</CardTitle>
        </CardHeader>
        <CardContent>
          {members.length ? (
            <ul className="divide-y divide-border text-sm">
              {members.map((member) => {
                const currentRole = member.roles?.[0] ?? "";
                const draft = roleDrafts[member.user_id] ?? currentRole;
                return (
                  <li
                    key={member.id}
                    className="flex flex-col gap-2 py-3 sm:flex-row sm:items-center sm:justify-between"
                  >
                    <div>
                      <span className="font-medium text-heading">{member.name ?? "Member"}</span>
                      {member.email ? <span className="ml-2 text-muted">{member.email}</span> : null}
                      {member.is_owner ? (
                        <span className="ml-2 text-xs text-accent-gold">Owner</span>
                      ) : null}
                    </div>
                    {!member.is_owner && roles?.length ? (
                      <div className="flex items-center gap-2">
                        <Select
                          value={draft}
                          onValueChange={(v) =>
                            setRoleDrafts((prev) => ({ ...prev, [member.user_id]: v }))
                          }
                        >
                          <SelectTrigger className="w-[200px] bg-card">
                            <SelectValue placeholder="Role" />
                          </SelectTrigger>
                          <SelectContent>
                            {roles.map((role) => (
                              <SelectItem key={role.id} value={role.name}>
                                {role.label}
                              </SelectItem>
                            ))}
                          </SelectContent>
                        </Select>
                        <Button
                          type="button"
                          size="sm"
                          variant="outline"
                          disabled={!draft || assignMutation.isPending}
                          onClick={() =>
                            assignMutation.mutate({ userId: member.user_id, role: draft })
                          }
                        >
                          Assign
                        </Button>
                      </div>
                    ) : (
                      <span className="text-xs text-muted">
                        {currentRole ? currentRole.replace(/^c\d+\./, "") : "—"}
                      </span>
                    )}
                  </li>
                );
              })}
            </ul>
          ) : (
            <EmptyState
              title="No members loaded"
              description="Ensure you are signed in to a chamber with active members."
            />
          )}
        </CardContent>
      </Card>

      <Card>
        <CardHeader>
          <CardTitle className="text-base">Pending invitations</CardTitle>
        </CardHeader>
        <CardContent>
          {invitations?.length ? (
            <ul className="divide-y divide-border text-sm">
              {invitations.map((inv) => (
                <li key={inv.id} className="flex justify-between py-2">
                  <span>{inv.email}</span>
                  <span className="text-muted capitalize">{inv.role}</span>
                </li>
              ))}
            </ul>
          ) : (
            <p className="text-sm text-muted">No invitations on file.</p>
          )}
        </CardContent>
      </Card>

      <Card>
        <CardHeader>
          <CardTitle className="text-base">Invite client portal user</CardTitle>
        </CardHeader>
        <CardContent className="grid gap-4 max-w-lg">
          <div className="space-y-2">
            <Label>Email</Label>
            <Input value={email} onChange={(e) => setEmail(e.target.value)} type="email" />
          </div>
          <div className="space-y-2">
            <Label>Client</Label>
            <ClientSelector value={clientId} onChange={(id) => setClientId(id)} />
          </div>
          <div className="space-y-2">
            <Label>Matter access</Label>
            <MatterSelector value={matterId} onChange={(id) => setMatterId(id)} clientId={clientId ?? undefined} />
          </div>
          <Button disabled={inviteMutation.isPending} onClick={() => inviteMutation.mutate()}>
            Send invitation
          </Button>
          {inviteMutation.isError && inviteMutation.error instanceof ApiError ? (
            <p className="text-xs text-destructive">{inviteMutation.error.message}</p>
          ) : null}
        </CardContent>
      </Card>
    </div>
  );
}