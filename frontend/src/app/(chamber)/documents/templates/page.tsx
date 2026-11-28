"use client";

import { useMutation, useQuery } from "@tanstack/react-query";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { useEffect, useMemo, useRef, useState } from "react";
import { toast } from "sonner";
import { PageHeader } from "@/components/layout/PageHeader";
import { MatterSelector } from "@/components/shared/MatterSelector";
import { LoadingSkeleton } from "@/components/shared/LoadingSkeleton";
import {
  fetchDocumentTemplates,
  generateDocumentDraft,
  previewDocumentTemplate,
} from "@/lib/api/documents";
import { fetchMatterCourtCases } from "@/lib/api/matters";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from "@/components/ui/select";
import type { DocumentTemplate } from "@/types/api";

export default function DocumentTemplatesPage() {
  const router = useRouter();
  const requestKeyRef = useRef<string | null>(null);

  const { data: templates, isLoading } = useQuery({
    queryKey: ["document-templates"],
    queryFn: fetchDocumentTemplates,
  });

  const [active, setActive] = useState<DocumentTemplate | null>(null);
  const [matterId, setMatterId] = useState<number | null>(null);
  const [courtCaseId, setCourtCaseId] = useState<number | null>(null);
  const [preview, setPreview] = useState("");
  const [overrides, setOverrides] = useState<Record<string, string>>({});
  const [missing, setMissing] = useState<string[]>([]);
  const [populated, setPopulated] = useState(false);

  const { data: courtCasesPage } = useQuery({
    queryKey: ["matter-court-cases", matterId],
    queryFn: () => fetchMatterCourtCases(matterId!),
    enabled: !!matterId,
  });
  const courtCases = useMemo(() => courtCasesPage?.data ?? [], [courtCasesPage?.data]);

  useEffect(() => {
    setCourtCaseId(null);
    setPreview("");
    setMissing([]);
    setPopulated(false);
    const vars = active?.variables ?? [];
    if (vars.length) {
      setOverrides(Object.fromEntries(vars.map((v) => [v, ""])));
    } else {
      setOverrides({});
    }
  }, [matterId, active?.id, active?.variables]);

  useEffect(() => {
    if (!matterId || !active) return;
    if (courtCases.length === 1 && courtCaseId !== courtCases[0].id) {
      setCourtCaseId(courtCases[0].id);
    }
  }, [matterId, active, courtCases, courtCaseId]);

  const needsCaseSelection = courtCases.length > 1 && !courtCaseId;

  const populateMutation = useMutation({
    mutationFn: async (vars: {
      templateId: number;
      matterId: number;
      courtCaseId: number | null;
    }) =>
      previewDocumentTemplate(vars.templateId, {
        matter_id: vars.matterId,
        court_case_id: vars.courtCaseId,
        overrides: {},
      }),
    onSuccess: (payload) => {
      const next = { ...(payload.context ?? {}) };
      setOverrides((prev) => {
        const merged: Record<string, string> = { ...prev };
        for (const key of active?.variables ?? Object.keys(next)) {
          merged[key] = next[key] ?? merged[key] ?? "";
        }
        return merged;
      });
      setPreview(payload.body);
      setMissing(payload.missing_placeholders ?? []);
      setPopulated(true);
    },
    onError: (err: Error) => toast.error(err.message),
  });

  useEffect(() => {
    if (!active || !matterId) return;
    if (courtCases.length > 1 && !courtCaseId) return;
    populateMutation.mutate({
      templateId: active.id,
      matterId,
      courtCaseId,
    });
    // Auto-fill once matter/case context is ready.
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [active?.id, matterId, courtCaseId]);

  const previewMutation = useMutation({
    mutationFn: () => {
      if (!active || !matterId) throw new Error("Select template and matter");
      if (needsCaseSelection) throw new Error("Select the relevant court case");
      return previewDocumentTemplate(active.id, {
        matter_id: matterId,
        court_case_id: courtCaseId,
        overrides,
      });
    },
    onSuccess: (payload) => {
      setPreview(payload.body);
      setMissing(payload.missing_placeholders ?? []);
    },
    onError: (err: Error) => toast.error(err.message),
  });

  const generateMutation = useMutation({
    mutationFn: () => {
      if (!active || !matterId) throw new Error("Select template and matter");
      if (needsCaseSelection) throw new Error("Select the relevant court case");
      if (!requestKeyRef.current) {
        requestKeyRef.current = crypto.randomUUID();
      }
      return generateDocumentDraft(active.id, {
        matter_id: matterId,
        court_case_id: courtCaseId,
        overrides,
        idempotency_key: requestKeyRef.current,
      });
    },
    onSuccess: (draft) => {
      toast.success(`Draft “${draft.title}” created`);
      requestKeyRef.current = null;
      router.push(`/documents/generated/${draft.id}`);
    },
    onError: (err: Error) => {
      toast.error(err.message || "Could not generate draft");
    },
  });

  const blankRequired = useMemo(
    () =>
      (active?.variables ?? []).filter((variable) => !(overrides[variable] ?? "").trim()),
    [active?.variables, overrides]
  );

  if (isLoading) return <LoadingSkeleton rows={6} />;

  return (
    <div className="space-y-6">
      <PageHeader
        title="Document templates"
        description="Populate placeholders from a matter and generate an editable internal draft."
        action={
          <div className="flex flex-wrap gap-2">
            <Button asChild variant="outline" size="sm">
              <Link href="/documents/generated">Generated drafts</Link>
            </Button>
            <Button asChild variant="outline" size="sm">
              <Link href="/documents">Back to documents</Link>
            </Button>
          </div>
        }
      />

      <div className="grid gap-4 lg:grid-cols-2">
        <div className="space-y-3">
          {(templates ?? []).map((template) => (
            <Card
              key={template.id}
              className={active?.id === template.id ? "ring-1 ring-antique-gold" : undefined}
            >
              <CardHeader className="pb-2">
                <CardTitle className="text-base">{template.name}</CardTitle>
              </CardHeader>
              <CardContent className="space-y-2 text-sm">
                <p className="text-xs text-muted">{template.template_type ?? "General"}</p>
                {template.variables?.length ? (
                  <p className="text-xs text-muted">
                    Placeholders: {template.variables.map((v) => `{{${v}}}`).join(", ")}
                  </p>
                ) : null}
                <Button
                  size="sm"
                  className="bg-antique-gold text-white hover:bg-hover-gold"
                  onClick={() => {
                    setActive(template);
                    requestKeyRef.current = null;
                  }}
                >
                  Use template
                </Button>
              </CardContent>
            </Card>
          ))}
        </div>

        <Card>
          <CardHeader>
            <CardTitle className="text-base">{active?.name ?? "Select a template"}</CardTitle>
          </CardHeader>
          <CardContent className="space-y-4">
            {active ? (
              <>
                <p className="rounded-md bg-warm-secondary/80 px-3 py-2 text-xs text-muted">
                  {active.template_disclaimer}
                </p>
                <div className="space-y-2">
                  <Label>Matter</Label>
                  <MatterSelector
                    value={matterId}
                    onChange={(id) => {
                      setMatterId(id);
                      requestKeyRef.current = null;
                    }}
                  />
                </div>

                {matterId && courtCases.length > 1 ? (
                  <div className="space-y-2">
                    <Label>Court case</Label>
                    <Select
                      value={courtCaseId ? String(courtCaseId) : undefined}
                      onValueChange={(value) => setCourtCaseId(Number(value))}
                    >
                      <SelectTrigger>
                        <SelectValue placeholder="Select the relevant case" />
                      </SelectTrigger>
                      <SelectContent>
                        {courtCases.map((courtCase) => (
                          <SelectItem key={courtCase.id} value={String(courtCase.id)}>
                            {courtCase.case_number}
                            {courtCase.court?.name ? ` · ${courtCase.court.name}` : ""}
                          </SelectItem>
                        ))}
                      </SelectContent>
                    </Select>
                    <p className="text-xs text-muted">
                      This matter has multiple linked cases. Choose one before generating.
                    </p>
                  </div>
                ) : null}

                {matterId && courtCases.length === 0 ? (
                  <p className="rounded-md border border-border bg-card px-3 py-2 text-xs text-muted">
                    No court case is linked. Case number and court name can be entered manually
                    if needed for a non-litigation matter.
                  </p>
                ) : null}

                {active.variables?.map((variable) => (
                  <div key={variable} className="space-y-1">
                    <Label className="text-xs capitalize">{variable.replace(/_/g, " ")}</Label>
                    <Input
                      value={overrides[variable] ?? ""}
                      onChange={(e) =>
                        setOverrides((prev) => ({ ...prev, [variable]: e.target.value }))
                      }
                      placeholder={
                        populated
                          ? `Value for {{${variable}}}`
                          : `Will populate from matter when available`
                      }
                    />
                  </div>
                ))}

                {blankRequired.length || missing.length ? (
                  <p className="text-xs text-amber-800">
                    Missing or blank: {(missing.length ? missing : blankRequired)
                      .map((v) => v.replace(/_/g, " "))
                      .join(", ")}
                    . Complete these before relying on the draft as final work product.
                  </p>
                ) : null}

                <div className="flex flex-wrap gap-2">
                  <Button
                    variant="outline"
                    disabled={!matterId || needsCaseSelection || previewMutation.isPending}
                    onClick={() => previewMutation.mutate()}
                  >
                    {previewMutation.isPending ? "Previewing…" : "Preview before generate"}
                  </Button>
                  <Button
                    className="bg-antique-gold text-white hover:bg-hover-gold"
                    disabled={
                      !matterId ||
                      needsCaseSelection ||
                      generateMutation.isPending ||
                      !active.body?.trim()
                    }
                    onClick={() => generateMutation.mutate()}
                  >
                    {generateMutation.isPending ? "Generating…" : "Generate draft"}
                  </Button>
                </div>
                {!active.body?.trim() ? (
                  <p className="text-xs text-destructive">
                    This template has no body content. Edit the template before generating.
                  </p>
                ) : null}
                {preview ? (
                  <pre className="max-h-72 overflow-auto rounded-md border border-border bg-card p-3 text-xs whitespace-pre-wrap">
                    {preview}
                  </pre>
                ) : null}
              </>
            ) : (
              <p className="text-sm text-muted">Choose a template to preview or generate.</p>
            )}
          </CardContent>
        </Card>
      </div>
    </div>
  );
}
