"use client";

import { useState } from "react";
import { useRouter } from "next/navigation";
import { Upload } from "lucide-react";
import { toast } from "sonner";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from "@/components/ui/select";
import { commitCauseListImport, importCauseListFile } from "@/lib/api/cause-lists";
import { ApiError } from "@/lib/api/client";
import type { Court } from "@/types/api";

interface CauseListImportStubProps {
  courts: Court[];
}

type PreviewRow = {
  row: number;
  mapped: Record<string, string>;
  duplicate?: boolean;
  match_status?: string;
  matched_court_case?: { id: number; case_number: string; title?: string | null } | null;
  warnings?: string[];
};

export function CauseListImportStub({ courts }: CauseListImportStubProps) {
  const router = useRouter();
  const [courtId, setCourtId] = useState<string>("");
  const [listDate, setListDate] = useState(new Date().toISOString().slice(0, 10));
  const [preview, setPreview] = useState<PreviewRow[] | null>(null);
  const [importKey, setImportKey] = useState<string | null>(null);
  const [sourceName, setSourceName] = useState("");
  const [meta, setMeta] = useState<{ matched?: number; unmatched?: number; duplicates?: number } | null>(null);
  const [uploading, setUploading] = useState(false);
  const [committing, setCommitting] = useState(false);
  const [manualMatches, setManualMatches] = useState<Record<number, string>>({});

  const onFile = async (file: File | null) => {
    if (!file) return;
    setUploading(true);
    setPreview(null);
    setImportKey(null);
    try {
      const result = await importCauseListFile(file, {
        courtId: courtId ? Number(courtId) : null,
        listDate,
      });
      setPreview(result.preview ?? []);
      setImportKey(result.import_key ?? null);
      setSourceName(result.source_name ?? file.name);
      setMeta({
        matched: result.meta?.matched,
        unmatched: result.meta?.unmatched,
        duplicates: result.meta?.duplicates,
      });
      toast.success("Preview ready — review matches before confirming import.");
    } catch (error) {
      if (error instanceof ApiError) toast.error(error.message);
      else toast.error("Import preview failed");
    } finally {
      setUploading(false);
    }
  };

  const confirmImport = async () => {
    if (!importKey || !preview?.length) return;
    setCommitting(true);
    try {
      const matches: Record<string, number> = {};
      Object.entries(manualMatches).forEach(([row, caseId]) => {
        if (caseId) matches[row] = Number(caseId);
      });
      const saved = await commitCauseListImport({
        import_key: importKey,
        source_name: sourceName,
        list_date: listDate,
        court_id: courtId ? Number(courtId) : null,
        entries: preview.map((row) => row.mapped),
        manual_matches: matches,
      });
      toast.success(`Imported ${saved.meta?.entries_count ?? preview.length} cause list entries`);
      router.push(`/cause-lists`);
    } catch (error) {
      if (error instanceof ApiError) toast.error(error.message);
      else toast.error("Import commit failed");
    } finally {
      setCommitting(false);
    }
  };

  return (
    <div className="rounded-lg border border-dashed border-border bg-warm-secondary/40 p-6 space-y-4">
      <div>
        <h3 className="text-sm font-semibold text-heading">Import cause list</h3>
        <p className="mt-1 text-sm text-muted">
          Upload a CSV exported from the court board. Preview and confirm before any rows are saved.
          Imported data stays unverified until reviewed.
        </p>
      </div>

      <div className="grid gap-4 sm:grid-cols-3">
        <div className="space-y-2">
          <Label>List date</Label>
          <Input type="date" value={listDate} onChange={(e) => setListDate(e.target.value)} />
        </div>
        <div className="space-y-2">
          <Label>Court (optional)</Label>
          <Select value={courtId} onValueChange={setCourtId}>
            <SelectTrigger className="bg-card">
              <SelectValue placeholder="Select court" />
            </SelectTrigger>
            <SelectContent>
              {courts.map((c) => (
                <SelectItem key={c.id} value={String(c.id)}>
                  {c.name}
                </SelectItem>
              ))}
            </SelectContent>
          </Select>
        </div>
        <div className="space-y-2">
          <Label>CSV file</Label>
          <Button type="button" variant="outline" className="w-full justify-start gap-2" disabled={uploading} asChild>
            <label className="cursor-pointer">
              <Upload className="h-4 w-4" />
              {uploading ? "Parsing…" : "Choose CSV"}
              <input
                type="file"
                className="sr-only"
                accept=".csv,.txt"
                onChange={(e) => onFile(e.target.files?.[0] ?? null)}
              />
            </label>
          </Button>
        </div>
      </div>

      {meta ? (
        <p className="text-xs text-muted">
          Matched {meta.matched ?? 0} · Unmatched {meta.unmatched ?? 0} · Duplicates in file{" "}
          {meta.duplicates ?? 0}
        </p>
      ) : null}

      {preview?.length ? (
        <>
          <div className="overflow-x-auto rounded-md border border-border bg-card">
            <table className="w-full text-sm">
              <thead>
                <tr className="border-b border-border bg-warm-secondary/60 text-left text-muted">
                  <th className="px-3 py-2">#</th>
                  <th className="px-3 py-2">Case</th>
                  <th className="px-3 py-2">CNR</th>
                  <th className="px-3 py-2">Match</th>
                  <th className="px-3 py-2">Manual case ID</th>
                </tr>
              </thead>
              <tbody>
                {preview.slice(0, 40).map((row) => (
                  <tr key={row.row} className="border-b border-border last:border-0">
                    <td className="px-3 py-2">{row.row}</td>
                    <td className="px-3 py-2">{row.mapped.case_number || "—"}</td>
                    <td className="px-3 py-2">{row.mapped.cnr_number || "—"}</td>
                    <td className="px-3 py-2">
                      {row.matched_court_case
                        ? `${row.matched_court_case.case_number}`
                        : row.duplicate
                          ? "Duplicate"
                          : "Unmatched"}
                    </td>
                    <td className="px-3 py-2">
                      {!row.matched_court_case ? (
                        <Input
                          className="h-8 w-28"
                          placeholder="Case ID"
                          value={manualMatches[row.row - 1] ?? ""}
                          onChange={(e) =>
                            setManualMatches((prev) => ({ ...prev, [row.row - 1]: e.target.value }))
                          }
                        />
                      ) : (
                        "—"
                      )}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
          <div className="flex justify-end gap-2">
            <Button
              className="bg-antique-gold text-white hover:bg-hover-gold"
              disabled={committing || !importKey}
              onClick={() => confirmImport()}
            >
              {committing ? "Importing…" : "Confirm import"}
            </Button>
          </div>
        </>
      ) : null}
    </div>
  );
}
