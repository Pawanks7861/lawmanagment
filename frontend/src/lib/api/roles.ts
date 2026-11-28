import { apiClient } from "./client";
import { unwrapData } from "./response";

export type PermissionMatrix = Record<string, { name: string; label: string }[]>;

export type ChamberRole = {
  id: number;
  name: string;
  label: string;
  is_system?: boolean;
  is_deletable?: boolean;
  permissions: string[];
};

export async function fetchPermissionMatrix(): Promise<PermissionMatrix> {
  const payload = await apiClient<{ data: PermissionMatrix }>("/api/v1/roles/permissions");
  return unwrapData(payload);
}

export async function fetchChamberRoles(): Promise<ChamberRole[]> {
  const payload = await apiClient<{ data: ChamberRole[] }>("/api/v1/roles");
  return unwrapData(payload);
}

export async function createChamberRole(body: { slug: string; permissions: string[] }) {
  const payload = await apiClient<{ data: ChamberRole }>("/api/v1/roles", {
    method: "POST",
    body: JSON.stringify(body),
  });
  return unwrapData(payload);
}

export async function syncRolePermissions(roleId: number, permissions: string[]) {
  const payload = await apiClient<{ data: { permissions: string[] } }>(
    `/api/v1/roles/${roleId}/permissions`,
    {
      method: "POST",
      body: JSON.stringify({ permissions }),
    }
  );
  return unwrapData(payload);
}

export async function assignUserRoles(userId: number, roles: string[]) {
  const payload = await apiClient<{ data: { user_id: number; roles: string[] } }>(
    `/api/v1/users/${userId}/roles`,
    {
      method: "POST",
      body: JSON.stringify({ roles }),
    }
  );
  return unwrapData(payload);
}