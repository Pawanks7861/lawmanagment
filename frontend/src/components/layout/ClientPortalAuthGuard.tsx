"use client";

import { useRouter } from "next/navigation";
import { useEffect } from "react";
import { useSession } from "@/lib/auth/session";
import { isClientPortalUser } from "@/lib/auth/roles";
import { Skeleton } from "@/components/ui/skeleton";

export function ClientPortalAuthGuard({ children }: { children: React.ReactNode }) {
  const { data: session, isLoading } = useSession();
  const router = useRouter();

  useEffect(() => {
    if (isLoading) return;
    if (!session) {
      router.replace("/login");
      return;
    }
    if (!isClientPortalUser(session.roles)) {
      router.replace("/dashboard");
    }
  }, [isLoading, session, router]);

  if (isLoading) {
    return (
      <div className="flex min-h-screen items-center justify-center bg-page-bg p-8">
        <Skeleton className="h-32 w-full max-w-md" />
      </div>
    );
  }

  if (!session || !isClientPortalUser(session.roles)) return null;

  return <>{children}</>;
}