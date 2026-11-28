"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import Link from "next/link";
import { useMemo, useState } from "react";
import { toast } from "sonner";
import { PageHeader } from "@/components/layout/PageHeader";
import { EmptyState } from "@/components/shared/EmptyState";
import { LoadingSkeleton } from "@/components/shared/LoadingSkeleton";
import {
  askAiConversation,
  createAiConversation,
  fetchAiConversation,
  fetchAiConversations,
  fetchAiSettings,
} from "@/lib/api/ai";
import { ApiError } from "@/lib/api/client";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Textarea } from "@/components/ui/textarea";

export default function AiAssistantPage() {
  const queryClient = useQueryClient();
  const [activeId, setActiveId] = useState<number | null>(null);
  const [message, setMessage] = useState("");

  const { data: settings, isLoading: settingsLoading } = useQuery({
    queryKey: ["ai-settings"],
    queryFn: fetchAiSettings,
  });
  const { data: conversations, isLoading } = useQuery({
    queryKey: ["ai-conversations"],
    queryFn: () => fetchAiConversations(),
  });
  const { data: active } = useQuery({
    queryKey: ["ai-conversation", activeId],
    queryFn: () => fetchAiConversation(activeId!),
    enabled: !!activeId,
  });

  const disabled = useMemo(
    () => !settings?.enabled || settings.provider === "disabled",
    [settings]
  );

  const start = useMutation({
    mutationFn: () => createAiConversation({ title: "New conversation" }),
    onSuccess: (row) => {
      setActiveId(row.id);
      queryClient.invalidateQueries({ queryKey: ["ai-conversations"] });
    },
    onError: (e: Error) => toast.error(e.message),
  });

  const ask = useMutation({
    mutationFn: () => askAiConversation(activeId!, { message }),
    onSuccess: () => {
      setMessage("");
      queryClient.invalidateQueries({ queryKey: ["ai-conversation", activeId] });
      queryClient.invalidateQueries({ queryKey: ["ai-conversations"] });
    },
    onError: (e: Error) => toast.error(e instanceof ApiError ? e.message : e.message),
  });

  if (isLoading || settingsLoading) return <LoadingSkeleton rows={8} />;

  return (
    <div className="space-y-6">
      <PageHeader
        title="AI Legal Assistant"
        description="Optional drafting and research aid. AI assists advocates — it does not replace legal judgment."
        action={
          <div className="flex flex-wrap gap-2">
            <Button asChild variant="outline" size="sm">
              <Link href="/ai/research">Legal Research</Link>
            </Button>
            <Button asChild variant="outline" size="sm">
              <Link href="/documents/ai-drafting">AI Drafting</Link>
            </Button>
            <Button asChild variant="outline" size="sm">
              <Link href="/settings/ai">AI Settings</Link>
            </Button>
          </div>
        }
      />

      {disabled ? (
        <Card className="border-amber-200 bg-amber-50/50">
          <CardContent className="p-4 text-sm">
            AI is disabled for this chamber. Configure a provider in{" "}
            <Link href="/settings/ai" className="text-antique-gold underline">
              Settings → AI Configuration
            </Link>
            . Clients, matters, hearings, and billing continue to work normally.
          </CardContent>
        </Card>
      ) : null}

      <div className="grid gap-4 lg:grid-cols-[260px_1fr]">
        <Card>
          <CardHeader className="flex flex-row items-center justify-between space-y-0">
            <CardTitle className="text-sm">Conversations</CardTitle>
            <Button size="sm" className="bg-antique-gold text-white hover:bg-hover-gold" onClick={() => start.mutate()}>
              New
            </Button>
          </CardHeader>
          <CardContent className="space-y-1">
            {(conversations ?? []).length === 0 ? (
              <p className="text-xs text-muted">No conversations yet.</p>
            ) : (
              (conversations ?? []).map((c) => (
                <button
                  key={c.id}
                  type="button"
                  onClick={() => setActiveId(c.id)}
                  className={`block w-full rounded-md px-2 py-2 text-left text-sm ${
                    activeId === c.id ? "bg-warm-secondary text-heading" : "hover:bg-warm-secondary/50"
                  }`}
                >
                  {c.title}
                </button>
              ))
            )}
          </CardContent>
        </Card>

        <Card>
          <CardHeader>
            <CardTitle className="text-base">{active?.title ?? "Select or start a conversation"}</CardTitle>
          </CardHeader>
          <CardContent className="space-y-4">
            {!activeId ? (
              <EmptyState title="No conversation selected" description="Start a new conversation to begin." />
            ) : (
              <>
                <div className="max-h-[420px] space-y-3 overflow-y-auto rounded-md border border-border bg-warm-secondary/20 p-3">
                  {(active?.messages ?? []).map((m) => (
                    <div key={m.id} className="text-sm">
                      <p className="text-xs uppercase tracking-wide text-muted">{m.role}</p>
                      <p className="whitespace-pre-wrap text-heading">{m.content}</p>
                      {m.sources?.length ? (
                        <ul className="mt-2 space-y-1 text-xs text-muted">
                          {m.sources.map((s, i) => (
                            <li key={i}>
                              Source: {String(s.label ?? s.source_id)}
                              {s.extract ? ` — “${String(s.extract).slice(0, 120)}…”` : ""}
                            </li>
                          ))}
                        </ul>
                      ) : null}
                      {m.metadata?.disclaimer ? (
                        <p className="mt-1 text-xs text-amber-800">{String(m.metadata.disclaimer)}</p>
                      ) : null}
                    </div>
                  ))}
                </div>
                <Textarea
                  rows={4}
                  value={message}
                  disabled={disabled}
                  onChange={(e) => setMessage(e.target.value)}
                  placeholder="Ask about an authorized matter or document…"
                />
                <Button
                  className="bg-antique-gold text-white hover:bg-hover-gold"
                  disabled={disabled || !message.trim() || ask.isPending}
                  onClick={() => ask.mutate()}
                >
                  {ask.isPending ? "Generating…" : "Send"}
                </Button>
              </>
            )}
          </CardContent>
        </Card>
      </div>
    </div>
  );
}
