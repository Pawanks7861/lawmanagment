import type { AuthMeResponse, ChamberUser } from "@/types/auth";

/** Spatie / system roles that imply chamber workspace access. */
const CHAMBER_WORKSPACE_ROLES = new Set([
  "chamber_owner",
  "advocate",
  "junior_advocate",
  "clerk",
  "accounts",
]);

export function isPlatformAdmin(user: {
  is_platform_admin?: boolean;
} | null | undefined): boolean {
  return Boolean(user?.is_platform_admin);
}

export function platformAdminHome(): string {
  return "/platform";
}

export function chamberHome(): string {
  return "/dashboard";
}

/** Normalize /me roles whether API sent a string[], Collection-like object, or {name} rows. */
export function normalizeRoleNames(roles: unknown): string[] {
  if (!roles) return [];
  if (Array.isArray(roles)) {
    return roles
      .map((role) => {
        if (typeof role === "string") return role;
        if (role && typeof role === "object" && "name" in role) {
          return String((role as { name: unknown }).name);
        }
        return "";
      })
      .filter(Boolean);
  }
  if (typeof roles === "object") {
    return Object.values(roles as Record<string, unknown>)
      .map((role) => (typeof role === "string" ? role : ""))
      .filter(Boolean);
  }
  return [];
}

export function isClientPortalUser(roles: string[] | undefined): boolean {
  const names = normalizeRoleNames(roles);
  return names.includes("client");
}

export function clientPortalHome(): string {
  return "/portal/dashboard";
}

/**
 * True when the user has an active chamber workspace (membership and/or chamber roles).
 * Dual-hat platform + chamber users qualify so chamber dashboard wins on login.
 */
export function hasChamberWorkspace(input: {
  user?: Pick<ChamberUser, "current_chamber_id"> | null;
  roles?: unknown;
  has_chamber_workspace?: boolean;
  current_chamber?: unknown;
}): boolean {
  if (input.has_chamber_workspace === true) {
    return true;
  }
  if (input.user?.current_chamber_id != null && input.user.current_chamber_id !== 0) {
    return true;
  }
  if (input.current_chamber && typeof input.current_chamber === "object") {
    return true;
  }
  const roles = normalizeRoleNames(input.roles);
  return roles.some((role) => CHAMBER_WORKSPACE_ROLES.has(role));
}

/**
 * Post-login / root landing path.
 * Priority: client portal → chamber workspace (incl. dual-hat) → platform-only → chamber default.
 */
export function homePathForUser(
  me: Pick<AuthMeResponse, "user" | "roles"> &
    Partial<Pick<AuthMeResponse, "has_chamber_workspace" | "current_chamber">> | null | undefined
): string {
  if (!me?.user) {
    return "/login";
  }
  const roles = normalizeRoleNames(me.roles);
  if (isClientPortalUser(roles)) {
    return clientPortalHome();
  }
  if (
    hasChamberWorkspace({
      user: me.user,
      roles,
      has_chamber_workspace: me.has_chamber_workspace,
      current_chamber: me.current_chamber,
    })
  ) {
    return chamberHome();
  }
  if (isPlatformAdmin(me.user)) {
    return platformAdminHome();
  }
  return chamberHome();
}
