"use client";

import { useEffect, useState } from "react";
import { toast } from "sonner";
import { apiClient } from "@/lib/api/client";
import { Button } from "@/components/ui/button";

interface ChamberRow {
  id: number;
  name: string;
  slug?: string;
  email?: string | null;
  is_active?: boolean;
  members_count?: number;
  clients_count?: number;
  matters_count?: number;
}

export default function PlatformChambersPage() {
  const [rows, setRows] = useState<ChamberRow[]>([]);
  const [error, setError] = useState<string | null>(null);
  const [busyId, setBusyId] = useState<number | null>(null);

  const load = async () => {
    try {
      const res = await apiClient<{ data: ChamberRow[] }>("/api/v1/platform/chambers");
      setRows(res.data ?? []);
      setError(null);
    } catch (e) {
      setError(e instanceof Error ? e.message : "Failed to load");
    }
  };

  useEffect(() => {
    void load();
  }, []);

  const toggleStatus = async (chamber: ChamberRow) => {
    const next = !(chamber.is_active !== false);
    const reason = window.prompt(
      next ? "Reason for activating this chamber?" : "Reason for deactivating this chamber?"
    );
    if (reason == null) return;
    setBusyId(chamber.id);
    try {
      await apiClient(`/api/v1/platform/chambers/${chamber.id}/status`, {
        method: "PATCH",
        body: JSON.stringify({ is_active: next, reason: reason.trim() || null }),
      });
      toast.success(next ? "Chamber activated" : "Chamber deactivated");
      await load();
    } catch (e) {
      toast.error(e instanceof Error ? e.message : "Status update failed");
    } finally {
      setBusyId(null);
    }
  };

  return (
    <div className="space-y-6">
      <div>
        <h1 className="font-serif text-3xl text-[#211C19]">Chambers</h1>
        <p className="mt-1 text-sm text-[#80796F]">
          Registry metadata and account status only — no confidential matter documents, client
          files, or financial ledgers.
        </p>
      </div>
      {error ? <p className="text-sm text-red-700">{error}</p> : null}
      <div className="overflow-hidden rounded-xl border border-[#E8E0D5] bg-white">
        <table className="w-full text-left text-sm">
          <thead className="bg-[#F4EEE6] text-[#80796F]">
            <tr>
              <th className="px-4 py-3 font-medium">Name</th>
              <th className="px-4 py-3 font-medium">Email</th>
              <th className="px-4 py-3 font-medium">Members</th>
              <th className="px-4 py-3 font-medium">Status</th>
              <th className="px-4 py-3 font-medium">Actions</th>
            </tr>
          </thead>
          <tbody>
            {rows.map((c) => (
              <tr key={c.id} className="border-t border-[#E8E0D5]">
                <td className="px-4 py-3 text-[#211C19]">{c.name}</td>
                <td className="px-4 py-3 text-[#45413D]">{c.email ?? "—"}</td>
                <td className="px-4 py-3">{c.members_count ?? "—"}</td>
                <td className="px-4 py-3">
                  {c.is_active === false ? "Inactive" : "Active"}
                </td>
                <td className="px-4 py-3">
                  <Button
                    size="sm"
                    variant="outline"
                    disabled={busyId === c.id}
                    onClick={() => toggleStatus(c)}
                  >
                    {c.is_active === false ? "Activate" : "Deactivate"}
                  </Button>
                </td>
              </tr>
            ))}
            {rows.length === 0 && !error ? (
              <tr>
                <td className="px-4 py-6 text-[#80796F]" colSpan={5}>
                  No chambers registered yet. Provision the first chamber with{" "}
                  <code className="text-xs">php artisan platform:provision-chamber</code>.
                </td>
              </tr>
            ) : null}
          </tbody>
        </table>
      </div>
    </div>
  );
}
