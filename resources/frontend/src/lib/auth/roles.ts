export function isPlatformAdmin(user: {
  is_platform_admin?: boolean;
} | null | undefined): boolean {
  return Boolean(user?.is_platform_admin);
}

export function platformAdminHome(): string {
  return "/platform";
}

export function isClientPortalUser(roles: string[] | undefined): boolean {
  if (!roles?.length) return false;
  return roles.includes("client");
}

export function clientPortalHome(): string {
  return "/portal/dashboard";
}