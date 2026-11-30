"use client";

import { useSession } from "@/lib/auth/session";

interface PermissionGuardProps {
  permission?: string;
  anyOf?: string[];
  allOf?: string[];
  children: React.ReactNode;
  fallback?: React.ReactNode;
}

export function PermissionGuard({
  permission,
  anyOf,
  allOf,
  children,
  fallback = null,
}: PermissionGuardProps) {
  const { data: session } = useSession();
  const permissions = session?.permissions ?? [];

  let allowed = true;
  if (permission) {
    allowed = permissions.includes(permission);
  } else if (anyOf?.length) {
    allowed = anyOf.some((p) => permissions.includes(p));
  } else if (allOf?.length) {
    allowed = allOf.every((p) => permissions.includes(p));
  }

  if (!allowed) return <>{fallback}</>;
  return <>{children}</>;
}