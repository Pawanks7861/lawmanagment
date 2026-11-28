"use client";

import { useMutation, useQuery } from "@tanstack/react-query";
import Link from "next/link";
import { useState } from "react";
import { toast } from "sonner";
import { PageHeader } from "@/components/layout/PageHeader";
import { LoadingSkeleton } from "@/components/shared/LoadingSkeleton";
import { createAiDraft, fetchAiSettings } from "@/lib/api/ai";
import { fetchMatters } from "@/lib/api/matters";
import { fetchDocumentTemplates } from "@/lib/api/documents";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Textarea } from "@/components/ui/textarea";
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from "@/components/ui/select";

export default function AiDraftingPage() {
  const [matterId, setMatterId] = useState("");
  const [templateId, setTemplateId] = useState("");
  const [docType, setDocType] = useState("Legal Notice");
  const [purpose, setPurpose] = useState("");
  const [instructions, setInstructions] = useState("");
  const [preview, setPreview] = useState("");
  const [draftId, setDraftId] = useState<number | null>(null);

  const { data: settings, isLoading: sLoading } = useQuery({ queryKey: ["ai-settings"], queryFn: fetchAiSettings });
  const { data: matters, isLoading: mLoading } = useQuery({
    queryKey: ["matters-ai-draft"],
    queryFn: () => fetchMatters({ per_page: 50 }),
  });
  const { data: templates } = useQuery({
    queryKey: ["document-templates-ai"],
    queryFn: () => fetchDocumentTemplates(),
  });

  const generate = useMutation({
    mutationFn: () =>
      createAiDraft({
        matter_id: Number(matterId),
        document_template_id: templateId ? Number(templateId) : null,
        document_type: docType,
        purpose,
        instructions,
        save_draft: true,
      }),
    onSuccess: (res) => {
      setPreview(res.data.generation.output_text ?? "");
      const id = (res.data.draft as { id?: number } | null)?.id ?? null;
      setDraftId(id);
      toast.success("Draft saved as Generated Document (status: draft)");
    },
    onError: (e: Error) => toast.error(e.message),
  });

  if (sLoading || mLoading) return <LoadingSkeleton rows={6} />;
  const disabled = !settings?.enabled || settings.provider === "disabled";

  return (
    <div className="space-y-6">
      <PageHeader
        title="AI Drafting"
        description="Generate reviewable drafts through existing Generated Documents. Never auto-approved or client-shared."
        action={
          <Button asChild variant="outline" size="sm">
            <Link href="/documents/generated">Generated Drafts</Link>
          </Button>
        }
      />

      <Card>
        <CardHeader>
          <CardTitle className="text-base">Draft inputs</CardTitle>
        </CardHeader>
        <CardContent className="grid gap-4 max-w-2xl">
          <div className="space-y-2">
            <Label>Matter</Label>
            <Select value={matterId} onValueChange={setMatterId}>
              <SelectTrigger className="bg-card">
                <SelectValue placeholder="Select matter" />
              </SelectTrigger>
              <SelectContent>
                {(matters?.data ?? []).map((m) => (
                  <SelectItem key={m.id} value={String(m.id)}>
                    {m.matter_number} — {m.title}
                  </SelectItem>
                ))}
              </SelectContent>
            </Select>
          </div>
          <div className="space-y-2">
            <Label>Document type</Label>
            <Input value={docType} onChange={(e) => setDocType(e.target.value)} />
          </div>
          <div className="space-y-2">
            <Label>Template (optional)</Label>
            <Select value={templateId || "none"} onValueChange={(v) => setTemplateId(v === "none" ? "" : v)}>
              <SelectTrigger className="bg-card">
                <SelectValue placeholder="None" />
              </SelectTrigger>
              <SelectContent>
                <SelectItem value="none">None</SelectItem>
                {(templates ?? []).map((t) => (
                  <SelectItem key={t.id} value={String(t.id)}>
                    {t.name}
                  </SelectItem>
                ))}
              </SelectContent>
            </Select>
          </div>
          <div className="space-y-2">
            <Label>Purpose</Label>
            <Input value={purpose} onChange={(e) => setPurpose(e.target.value)} />
          </div>
          <div className="space-y-2">
            <Label>Instructions</Label>
            <Textarea rows={4} value={instructions} onChange={(e) => setInstructions(e.target.value)} />
          </div>
          <Button
            className="bg-antique-gold text-white hover:bg-hover-gold w-fit"
            disabled={disabled || !matterId || generate.isPending}
            onClick={() => generate.mutate()}
          >
            {generate.isPending ? "Generating…" : "Generate draft"}
          </Button>
        </CardContent>
      </Card>

      {preview ? (
        <Card>
          <CardHeader className="flex flex-row items-center justify-between">
            <CardTitle className="text-base">Draft preview (requires advocate review)</CardTitle>
            {draftId ? (
              <Button asChild size="sm" variant="outline">
                <Link href={`/documents/generated/${draftId}`}>Open editor</Link>
              </Button>
            ) : null}
          </CardHeader>
          <CardContent>
            <pre className="whitespace-pre-wrap text-sm">{preview}</pre>
          </CardContent>
        </Card>
      ) : null}
    </div>
  );
}
