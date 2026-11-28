"use client";

import { useEffect, useState } from "react";
import { apiClient } from "@/lib/api/client";

interface PlatformDashboard {
  chambers_count: number;
  users_count: number;
}

export default function PlatformDashboardPage() {
  const [data, setData] = useState<PlatformDashboard | null>(null);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    (async () => {
      try {
        const res = await apiClient<{ data: PlatformDashboard }>(
          "/api/v1/platform/dashboard"
        );
        setData(res.data ?? (res as unknown as PlatformDashboard));
      } catch (e) {
        setError(e instanceof Error ? e.message : "Failed to load");
      }
    })();
  }, []);

  return (
    <div className="space-y-6">
      <div>
        <h1 className="font-serif text-3xl text-[#211C19]">Platform dashboard</h1>
        <p className="mt-1 text-sm text-[#80796F]">
          Operational overview only. Confidential chamber documents are not
          accessible here by default.
        </p>
      </div>
      {error ? (
        <p className="text-sm text-red-700">{error}</p>
      ) : (
        <div className="grid gap-4 sm:grid-cols-2">
          <div className="rounded-xl border border-[#E8E0D5] bg-white p-6 shadow-sm">
            <p className="text-sm text-[#80796F]">Registered chambers</p>
            <p className="mt-2 text-3xl font-semibold text-[#211C19]">
              {data?.chambers_count ?? "—"}
            </p>
          </div>
          <div className="rounded-xl border border-[#E8E0D5] bg-white p-6 shadow-sm">
            <p className="text-sm text-[#80796F]">Users</p>
            <p className="mt-2 text-3xl font-semibold text-[#211C19]">
              {data?.users_count ?? "—"}
            </p>
          </div>
        </div>
      )}
    </div>
  );
}
