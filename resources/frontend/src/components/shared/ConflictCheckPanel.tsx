"use client";

import { useMutation } from "@tanstack/react-query";
import { AlertTriangle, Loader2 } from "lucide-react";
import Link from "next/link";
import { runConflictCheck } from "@/lib/api/conflict-checks";
import type { ConflictMatch } from "@/types/api";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";

interface ConflictCheckPanelProps {
  clientId?: number;
  names: string[];
  title?: string;
}

export function ConflictCheckPanel({
  clientId,
  names,
  title = "Conflict check",
}: ConflictCheckPanelProps) {
  const mutation = useMutation({
    mutationFn: () =>
      runConflictCheck({
        client_id: clientId,
        name: names[0],
        party_names: names.filter(Boolean),
      }),
  });

  const matches: ConflictMatch[] = mutation.data?.matches ?? [];

  return (
    <Card className="border-amber-200/80 bg-amber-50/40">
      <CardHeader className="pb-2">
        <CardTitle className="flex items-center gap-2 text-base text-heading">
          <AlertTriangle className="h-4 w-4 text-amber-700" />
          {title}
        </CardTitle>
      </CardHeader>
      <CardContent className="space-y-3 text-sm">
        <p className="text-muted">
          Run a chamber-wide check against client and party names.{" "}
          <strong className="font-medium text-heading">
            No match does not mean there is no conflict
          </strong>{" "}
          — always apply professional judgment.
        </p>
        <button
          type="button"
          onClick={() => mutation.mutate()}
          disabled={mutation.isPending || names.every((n) => !n?.trim())}
          className="text-sm font-medium text-antique-gold underline-offset-2 hover:underline disabled:opacity-50"
        >
          {mutation.isPending ? (
            <span className="inline-flex items-center gap-2">
              <Loader2 className="h-3 w-3 animate-spin" />
              Checking…
            </span>
          ) : (
            "Run conflict check"
          )}
        </button>
        {mutation.isSuccess && matches.length === 0 ? (
          <p className="rounded-md border border-border bg-card px-3 py-2 text-muted">
            No possible matches returned. Continue only if you have cleared conflicts
            independently.
          </p>
        ) : null}
        {matches.length > 0 ? (
          <ul className="space-y-2 rounded-md border border-amber-200 bg-card p-3">
            {matches.map((m) => (
              <li key={`${m.type}-${m.id}`} className="text-body">
                <span className="font-medium text-heading">{m.name}</span>
                <span className="text-muted"> — {m.type}</span>
                {m.reason ? (
                  <span className="block text-xs text-muted">{m.reason}</span>
                ) : null}
                {m.client_id ? (
                  <Link
                    href={`/clients/${m.client_id}`}
                    className="text-xs text-antique-gold hover:underline"
                  >
                    View client
                  </Link>
                ) : null}
                {m.matter_id ? (
                  <Link
                    href={`/matters/${m.matter_id}`}
                    className="ml-2 text-xs text-antique-gold hover:underline"
                  >
                    View matter
                  </Link>
                ) : null}
              </li>
            ))}
          </ul>
        ) : null}
      </CardContent>
    </Card>
  );
}