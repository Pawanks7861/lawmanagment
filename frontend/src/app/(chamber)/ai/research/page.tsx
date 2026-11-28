"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import Link from "next/link";
import { useState } from "react";
import { toast } from "sonner";
import { PageHeader } from "@/components/layout/PageHeader";
import { LoadingSkeleton } from "@/components/shared/LoadingSkeleton";
import {
  createResearchSource,
  fetchAiSettings,
  fetchResearchSources,
  runAiResearch,
} from "@/lib/api/ai";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Textarea } from "@/components/ui/textarea";

export default function AiResearchPage() {
  const queryClient = useQueryClient();
  const [question, setQuestion] = useState("");
  const [title, setTitle] = useState("");
  const [body, setBody] = useState("");
  const [result, setResult] = useState<string>("");

  const { data: settings, isLoading: sLoading } = useQuery({ queryKey: ["ai-settings"], queryFn: fetchAiSettings });
  const { data: sources, isLoading } = useQuery({ queryKey: ["ai-research-sources"], queryFn: fetchResearchSources });

  const addSource = useMutation({
    mutationFn: () =>
      createResearchSource({
        source_type: "chamber_material",
        title,
        body_text: body,
        version_label: "chamber upload",
        jurisdiction: "India",
      }),
    onSuccess: () => {
      toast.success("Research source registered");
      setTitle("");
      setBody("");
      queryClient.invalidateQueries({ queryKey: ["ai-research-sources"] });
    },
    onError: (e: Error) => toast.error(e.message),
  });

  const research = useMutation({
    mutationFn: () => runAiResearch({ question }),
    onSuccess: (res) => {
      setResult(res.data.output_text ?? "");
      toast.message(res.meta?.note ? String(res.meta.note) : "Research draft ready for review");
    },
    onError: (e: Error) => toast.error(e.message),
  });

  if (isLoading || sLoading) return <LoadingSkeleton rows={6} />;

  const disabled = !settings?.enabled || settings.provider === "disabled";

  return (
    <div className="space-y-6">
      <PageHeader
        title="Indian Legal Research"
        description="Source-backed research using chamber-registered materials only — not a comprehensive case-law database."
        action={
          <Button asChild variant="outline" size="sm">
            <Link href="/ai">Back to Assistant</Link>
          </Button>
        }
      />

      <Card>
        <CardHeader>
          <CardTitle className="text-base">Ask a research question</CardTitle>
        </CardHeader>
        <CardContent className="space-y-3">
          <Textarea rows={4} value={question} onChange={(e) => setQuestion(e.target.value)} disabled={disabled} />
          <Button
            className="bg-antique-gold text-white hover:bg-hover-gold"
            disabled={disabled || !question.trim() || research.isPending}
            onClick={() => research.mutate()}
          >
            {research.isPending ? "Researching…" : "Run research"}
          </Button>
          {result ? (
            <div className="rounded-md border border-border bg-warm-secondary/20 p-3 text-sm whitespace-pre-wrap">
              {result}
            </div>
          ) : null}
        </CardContent>
      </Card>

      <div className="grid gap-4 lg:grid-cols-2">
        <Card>
          <CardHeader>
            <CardTitle className="text-base">Registered sources ({sources?.length ?? 0})</CardTitle>
          </CardHeader>
          <CardContent className="space-y-2 text-sm">
            {(sources ?? []).length === 0 ? (
              <p className="text-muted">No sources yet. Register statutes/judgments your chamber is authorized to use.</p>
            ) : (
              (sources ?? []).map((s) => (
                <div key={String(s.id)} className="border-b border-border py-2">
                  <p className="font-medium text-heading">{String(s.title)}</p>
                  <p className="text-xs text-muted">
                    {String(s.source_type)} · {String(s.citation ?? "—")} · {String(s.version_label ?? "")}
                  </p>
                </div>
              ))
            )}
          </CardContent>
        </Card>
        <Card>
          <CardHeader>
            <CardTitle className="text-base">Register authorized source</CardTitle>
          </CardHeader>
          <CardContent className="space-y-3">
            <div className="space-y-2">
              <Label>Title</Label>
              <Input value={title} onChange={(e) => setTitle(e.target.value)} />
            </div>
            <div className="space-y-2">
              <Label>Body / extract</Label>
              <Textarea rows={5} value={body} onChange={(e) => setBody(e.target.value)} />
            </div>
            <Button
              variant="outline"
              disabled={!title.trim() || !body.trim() || addSource.isPending}
              onClick={() => addSource.mutate()}
            >
              Save source
            </Button>
          </CardContent>
        </Card>
      </div>
    </div>
  );
}
