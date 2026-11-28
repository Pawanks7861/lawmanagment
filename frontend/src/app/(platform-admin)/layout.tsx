"use client";

import Link from "next/link";
import { usePathname, useRouter } from "next/navigation";
import { useEffect, useState } from "react";
import { Scale } from "lucide-react";
import { fetchMe, logout } from "@/lib/api/auth";
import type { AuthMeResponse } from "@/types/auth";

export default function PlatformAdminLayout({
  children,
}: {
  children: React.ReactNode;
}) {
  const router = useRouter();
  const pathname = usePathname();
  const [user, setUser] = useState<AuthMeResponse["user"] | null>(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    let cancelled = false;
    (async () => {
      try {
        const me = await fetchMe();
        if (cancelled) return;
        if (!me.user?.is_platform_admin) {
          router.replace("/login");
          return;
        }
        setUser(me.user);
      } catch {
        if (!cancelled) router.replace("/login");
      } finally {
        if (!cancelled) setLoading(false);
      }
    })();
    return () => {
      cancelled = true;
    };
  }, [router]);

  if (loading) {
    return (
      <div className="flex min-h-screen items-center justify-center bg-page-bg text-muted">
        Loading platform console…
      </div>
    );
  }

  return (
    <div className="min-h-screen bg-page-bg">
      <aside className="fixed inset-y-0 left-0 z-40 flex w-64 flex-col bg-sidebar text-white">
        <div className="flex h-14 items-center gap-2 border-b border-white/10 px-4">
          <div className="flex h-8 w-8 items-center justify-center rounded-lg bg-antique-gold/20 ring-1 ring-antique-gold/40">
            <Scale className="h-4 w-4 text-premium-gold" />
          </div>
          <div className="min-w-0">
            <p className="truncate text-[13px] font-bold text-white">Advocate Suite</p>
            <p className="truncate text-[10px] text-white/55">Platform Admin</p>
          </div>
        </div>
        <nav className="flex-1 space-y-0.5 p-2 text-sm">
          <Link
            href="/platform"
            className={`flex items-center rounded-lg px-3 py-2 font-medium transition-colors ${
              pathname === "/platform"
                ? "bg-white/10 text-white"
                : "text-white/70 hover:bg-white/5 hover:text-white"
            }`}
          >
            Dashboard
          </Link>
          <Link
            href="/platform/chambers"
            className={`flex items-center rounded-lg px-3 py-2 font-medium transition-colors ${
              pathname?.startsWith("/platform/chambers")
                ? "bg-white/10 text-white"
                : "text-white/70 hover:bg-white/5 hover:text-white"
            }`}
          >
            Chambers
          </Link>
        </nav>
        <div className="border-t border-white/10 p-4 text-xs">
          <p className="truncate text-sm text-white">{user?.name}</p>
          <button
            type="button"
            className="mt-2 text-premium-gold hover:underline"
            onClick={async () => {
              await logout();
              router.replace("/login");
            }}
          >
            Logout
          </button>
        </div>
      </aside>
      <div className="lg:pl-64">
        <main className="mx-auto max-w-7xl overflow-auto px-3 py-5 sm:px-6 sm:py-6">
          {children}
        </main>
      </div>
    </div>
  );
}
