"use client";

import { useRouter } from "next/navigation";
import { useEffect } from "react";
import { homePathForUser } from "@/lib/auth/roles";
import { useSession } from "@/lib/auth/session";
import { Skeleton } from "@/components/ui/skeleton";

/**
 * Role-aware entry for `/` (and reuse after login). Unauthenticated users → /login.
 */
export function HomeLanding() {
  const router = useRouter();
  const { data: session, isLoading, isError } = useSession();

  useEffect(() => {
    if (isLoading) return;
    if (!session) {
      router.replace("/login");
      return;
    }
    router.replace(homePathForUser(session));
  }, [isLoading, session, isError, router]);

  return (
    <div className="flex min-h-screen items-center justify-center bg-page-bg p-8">
      <div className="w-full max-w-md space-y-4">
        <Skeleton className="h-8 w-3/4" />
        <Skeleton className="h-24 w-full" />
      </div>
    </div>
  );
}
