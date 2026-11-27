"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import Link from "next/link";
import { useEffect, useState } from "react";
import { toast } from "sonner";
import { PageHeader } from "@/components/layout/PageHeader";
import { LoadingSkeleton } from "@/components/shared/LoadingSkeleton";
import {
  fetchAiSettings,
  fetchAiUsage,
  testAiConnection,
  updateAiSettings,
} from "@/lib/api/ai";
import { ApiError } from "@/lib/api/client";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Checkbox } from "@/components/ui/checkbox";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from "@/components/ui/select";

export default function AiSettingsPage() {
  const queryClient = useQueryClient();
  const { data, isLoading } = useQuery({ queryKey: ["ai-settings"], queryFn: fetchAiSettings });
  const { data: usage } = useQuery({ queryKey: ["ai-usage"], queryFn: fetchAiUsage });

  const [enabled, setEnabled] = useState(false);
  const [provider, setProvider] = useState("disabled");
  const [model, setModel] = useState("gpt-4o-mini");
  const [apiKey, setApiKey] = useState("");
  const [baseUrl, setBaseUrl] = useState("https://api.openai.com/v1");
  const [ack, setAck] = useState(false);
  const [monthlyLimit, setMonthlyLimit] = useState("");

  useEffect(() => {
    if (!data) return;
    setEnabled(data.enabled);
    setProvider(data.provider);
    setModel(data.model || "gpt-4o-mini");
    setBaseUrl(data.base_url || "https://api.openai.com/v1");
    setAck(!!data.data_processing_acknowledged);
    setMonthlyLimit(data.monthly_request_limit ? String(data.monthly_request_limit) : "");
  }, [data]);

  const save = useMutation({
    mutationFn: () =>
      updateAiSettings({
        enabled,
        provider,
        model,
        api_key: apiKey || undefined,
        base_url: provider === "openai_compatible" ? baseUrl : undefined,
        monthly_request_limit: monthlyLimit ? Number(monthlyLimit) : null,
        data_processing_acknowledged: ack,
      }),
    onSuccess: () => {
      toast.success("AI settings saved");
      setApiKey("");
      queryClient.invalidateQueries({ queryKey: ["ai-settings"] });
      queryClient.invalidateQueries({ queryKey: ["ai-usage"] });
    },
    onError: (e: Error) => toast.error(e instanceof ApiError ? e.message : e.message),
  });

  if (isLoading) return <LoadingSkeleton rows={6} />;

  return (
    <div className="space-y-6">
      <PageHeader
        title="AI Configuration"
        description="Optional AI assistance. Existing Advocate Suite features work with AI disabled. Credentials never appear in API responses."
        action={
          <Button asChild variant="outline" size="sm">
            <Link href="/settings">Back</Link>
          </Button>
        }
      />

      <Card>
        <CardHeader>
          <CardTitle className="text-base">Provider</CardTitle>
        </CardHeader>
        <CardContent className="space-y-4 max-w-xl">
          <label className="flex items-center gap-2 text-sm">
            <Checkbox checked={enabled} onCheckedChange={(v) => setEnabled(v === true)} />
            Enable AI for this chamber
          </label>
          <div className="space-y-2">
            <Label>Provider</Label>
            <Select value={provider} onValueChange={setProvider}>
              <SelectTrigger className="bg-card">
                <SelectValue />
              </SelectTrigger>
              <SelectContent>
                <SelectItem value="disabled">Disabled</SelectItem>
                <SelectItem value="mock">Mock (test data only)</SelectItem>
                <SelectItem value="openai_compatible">OpenAI-compatible (Chat Completions API)</SelectItem>
              </SelectContent>
            </Select>
          </div>
          {provider === "openai_compatible" ? (
            <>
              <div className="space-y-2">
                <Label>Model</Label>
                <Input value={model} onChange={(e) => setModel(e.target.value)} placeholder="gpt-4o-mini" />
              </div>
              <div className="space-y-2">
                <Label>API key {data?.has_api_key ? "(saved — enter to replace)" : ""}</Label>
                <Input
                  type="password"
                  value={apiKey}
                  onChange={(e) => setApiKey(e.target.value)}
                  placeholder="sk-…"
                  autoComplete="off"
                />
              </div>
              <div className="space-y-2">
                <Label>Base URL</Label>
                <Input value={baseUrl} onChange={(e) => setBaseUrl(e.target.value)} />
              </div>
              <label className="flex items-start gap-2 text-sm text-muted">
                <Checkbox checked={ack} onCheckedChange={(v) => setAck(v === true)} />
                <span>
                  I acknowledge confidential matter data may be sent to the configured external provider per that
                  provider&apos;s contract. This is not a DPDP compliance certification.
                </span>
              </label>
            </>
          ) : null}
          <div className="space-y-2">
            <Label>Monthly request limit (optional)</Label>
            <Input value={monthlyLimit} onChange={(e) => setMonthlyLimit(e.target.value)} placeholder="e.g. 200" />
          </div>
          <div className="flex flex-wrap gap-2">
            <Button
              className="bg-antique-gold text-white hover:bg-hover-gold"
              disabled={save.isPending}
              onClick={() => save.mutate()}
            >
              Save
            </Button>
            <Button
              variant="outline"
              onClick={() =>
                testAiConnection()
                  .then((r) =>
                    r.data.connected
                      ? toast.success(r.data.message)
                      : toast.error(r.data.message)
                  )
                  .catch((e: Error) => toast.error(e.message))
              }
            >
              Test connection
            </Button>
          </div>
        </CardContent>
      </Card>

      <Card>
        <CardHeader>
          <CardTitle className="text-base">Usage (this month)</CardTitle>
        </CardHeader>
        <CardContent className="grid gap-3 sm:grid-cols-3 text-sm">
          <div>
            <p className="text-muted">Requests</p>
            <p className="text-lg text-heading">{String(usage?.total_requests ?? 0)}</p>
          </div>
          <div>
            <p className="text-muted">Successful</p>
            <p className="text-lg text-heading">{String(usage?.successful_requests ?? 0)}</p>
          </div>
          <div>
            <p className="text-muted">Failed</p>
            <p className="text-lg text-heading">{String(usage?.failed_requests ?? 0)}</p>
          </div>
          <p className="sm:col-span-3 text-xs text-muted">{String(usage?.cost_note ?? "")}</p>
        </CardContent>
      </Card>
    </div>
  );
}
