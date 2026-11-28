"use client";

import { useRouter } from "next/navigation";
import { useEffect } from "react";
import { useSession } from "@/lib/auth/session";
import { clientPortalHome, isClientPortalUser } from "@/lib/auth/roles";
import { Skeleton } from "@/components/ui/skeleton";

export function ChamberAuthGuard({ children }: { children: React.ReactNode }) {
  const { data: session, isLoading, isError } = useSession();
  const router = useRouter();

  useEffect(() => {
    if (isLoading) return;
    if (!session) {
      router.replace("/login");
      return;
    }
    if (isClientPortalUser(session.roles)) {
      router.replace(clientPortalHome());
    }
  }, [isLoading, session, router]);

  if (isLoading) {
    return (
      <div className="flex min-h-screen items-center justify-center bg-page-bg p-8">
        <div className="w-full max-w-md space-y-4">
          <Skeleton className="h-8 w-3/4" />
          <Skeleton className="h-32 w-full" />
          <Skeleton className="h-4 w-full" />
        </div>
      </div>
    );
  }

  if (!session && !isError) {
    return null;
  }

  if (!session || isClientPortalUser(session.roles)) {
    return null;
  }

  return <>{children}</>;
}