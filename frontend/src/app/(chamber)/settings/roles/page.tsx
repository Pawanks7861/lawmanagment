"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { useMemo, useState } from "react";
import { toast } from "sonner";
import Link from "next/link";
import { PageHeader } from "@/components/layout/PageHeader";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Checkbox } from "@/components/ui/checkbox";
import {
  createChamberRole,
  fetchChamberRoles,
  fetchPermissionMatrix,
  type PermissionMatrix,
} from "@/lib/api/roles";
import { fetchTeamMembers } from "@/lib/api/team";
import { LoadingSkeleton } from "@/components/shared/LoadingSkeleton";

export default function RolesSettingsPage() {
  const queryClient = useQueryClient();
  const [slug, setSlug] = useState("");
  const [selectedPermissions, setSelectedPermissions] = useState<string[]>([]);

  const { data: matrix, isLoading: loadingMatrix } = useQuery({
    queryKey: ["roles", "permissions"],
    queryFn: fetchPermissionMatrix,
  });

  const { data: roles, isLoading: loadingRoles } = useQuery({
    queryKey: ["roles", "list"],
    queryFn: fetchChamberRoles,
  });

  const { data: team } = useQuery({
    queryKey: ["team-members"],
    queryFn: fetchTeamMembers,
  });

  const customRoles = useMemo(() => roles?.filter((r) => !r.is_system) ?? [], [roles]);

  const createMutation = useMutation({
    mutationFn: () => createChamberRole({ slug, permissions: selectedPermissions }),
    onSuccess: () => {
      toast.success("Custom role created");
      queryClient.invalidateQueries({ queryKey: ["roles"] });
      setSlug("");
      setSelectedPermissions([]);
    },
    onError: (err: Error) => toast.error(err.message),
  });

  const togglePermission = (name: string, checked: boolean) => {
    setSelectedPermissions((prev) =>
      checked ? [...prev, name] : prev.filter((p) => p !== name)
    );
  };

  return (
    <div className="space-y-6">
      <PageHeader
        title="Roles & permissions"
        description="Custom chamber roles use the c{chamberId}.slug naming convention."
        action={
          <Button asChild variant="outline" size="sm">
            <Link href="/settings">Back to settings</Link>
          </Button>
        }
      />

      <Card>
        <CardHeader>
          <CardTitle className="text-base">Create custom role</CardTitle>
        </CardHeader>
        <CardContent className="space-y-4">
          <div className="grid gap-2 max-w-md">
            <Label htmlFor="slug">Role slug</Label>
            <Input
              id="slug"
              placeholder="billing-readonly"
              value={slug}
              onChange={(e) => setSlug(e.target.value)}
            />
          </div>
          {loadingMatrix ? (
            <LoadingSkeleton rows={4} />
          ) : (
            <PermissionMatrixCheckboxes
              matrix={matrix ?? {}}
              selected={selectedPermissions}
              onToggle={togglePermission}
            />
          )}
          <Button
            className="bg-accent-gold text-white hover:bg-accent-gold/90"
            disabled={!slug || createMutation.isPending}
            onClick={() => createMutation.mutate()}
          >
            Create role
          </Button>
        </CardContent>
      </Card>

      <Card>
        <CardHeader>
          <CardTitle className="text-base">Custom roles</CardTitle>
        </CardHeader>
        <CardContent>
          {loadingRoles ? (
            <LoadingSkeleton rows={3} />
          ) : customRoles.length ? (
            <ul className="divide-y divide-border text-sm">
              {customRoles.map((role) => (
                <li key={role.id} className="py-2">
                  <span className="font-medium text-heading">{role.label}</span>
                  <span className="ml-2 text-muted">{role.name}</span>
                  <p className="text-xs text-muted mt-1">
                    {role.permissions?.length ? role.permissions.join(", ") : "No permissions"}
                  </p>
                </li>
              ))}
            </ul>
          ) : (
            <p className="text-sm text-muted">No custom roles yet.</p>
          )}
        </CardContent>
      </Card>

      <Card>
        <CardHeader>
          <CardTitle className="text-base">Assign from team</CardTitle>
        </CardHeader>
        <CardContent className="text-sm text-muted">
          Open{" "}
          <Link href="/team" className="text-accent-gold underline">
            Team
          </Link>{" "}
          to pick a member, then use the roles API (`POST /api/v1/users/:id/roles`) — UI assignment
          wiring can extend team cards with role pickers.
          {team && Array.isArray(team) ? ` (${team.length} members loaded)` : null}
        </CardContent>
      </Card>
    </div>
  );
}

function PermissionMatrixCheckboxes({
  matrix,
  selected,
  onToggle,
}: {
  matrix: PermissionMatrix;
  selected: string[];
  onToggle: (name: string, checked: boolean) => void;
}) {
  return (
    <div className="grid gap-4 md:grid-cols-2">
      {Object.entries(matrix).map(([module, permissions]) => (
        <div key={module} className="rounded-md border border-border p-3">
          <p className="mb-2 text-xs font-semibold uppercase text-muted">{module}</p>
          <ul className="space-y-2">
            {permissions.map((perm) => (
              <li key={perm.name} className="flex items-center gap-2">
                <Checkbox
                  id={perm.name}
                  checked={selected.includes(perm.name)}
                  onCheckedChange={(v) => onToggle(perm.name, v === true)}
                />
                <Label htmlFor={perm.name} className="text-sm font-normal">
                  {perm.label}
                </Label>
              </li>
            ))}
          </ul>
        </div>
      ))}
    </div>
  );
}