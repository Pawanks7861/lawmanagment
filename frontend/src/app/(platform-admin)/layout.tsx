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
      <div className="flex min-h-screen items-center justify-center bg-[#FAF8F5] text-[#80796F]">
        Loading platform console…
      </div>
    );
  }

  return (
    <div className="flex min-h-screen bg-[#FAF8F5]">
      <aside className="flex w-64 flex-col bg-[#211C19] text-[#E8E0D5]">
        <div className="border-b border-white/10 px-5 py-6">
          <div className="flex items-center gap-2 text-[#D7AE6A]">
            <Scale className="h-6 w-6" />
            <div>
              <p className="font-serif text-lg text-white">Advocate Suite</p>
              <p className="text-xs text-[#80796F]">Platform Admin</p>
            </div>
          </div>
        </div>
        <nav className="flex-1 space-y-1 p-3 text-sm">
          <Link
            href="/platform"
            className={`block rounded-md px-3 py-2 ${
              pathname === "/platform"
                ? "bg-[#B58A49] text-white"
                : "hover:bg-white/5"
            }`}
          >
            Dashboard
          </Link>
          <Link
            href="/platform/chambers"
            className={`block rounded-md px-3 py-2 ${
              pathname?.startsWith("/platform/chambers")
                ? "bg-[#B58A49] text-white"
                : "hover:bg-white/5"
            }`}
          >
            Chambers
          </Link>
        </nav>
        <div className="border-t border-white/10 p-4 text-xs">
          <p className="text-white">{user?.name}</p>
          <button
            type="button"
            className="mt-2 text-[#D7AE6A] hover:underline"
            onClick={async () => {
              await logout();
              router.replace("/login");
            }}
          >
            Logout
          </button>
        </div>
      </aside>
      <main className="flex-1 overflow-auto p-8">{children}</main>
    </div>
  );
}
