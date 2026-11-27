"use client";

import { useMemo, useState } from "react";
import { Plus, Trash2 } from "lucide-react";
import { ClientSelector } from "@/components/shared/ClientSelector";
import { MatterSelector } from "@/components/shared/MatterSelector";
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
import { Textarea } from "@/components/ui/textarea";
import { formatInr } from "@/lib/utils";
import type { Invoice, InvoiceInput, InvoiceItem } from "@/types/api";

const SERVICE_PRESETS = [
  "Consultation fee",
  "Court appearance fee",
  "Legal notice drafting",
  "Petition drafting",
  "Document review",
  "Agreement drafting",
  "Professional legal services",
  "Other legal service",
];

const LINE_TYPES = [
  { value: "professional_fee", label: "Professional fee" },
  { value: "reimbursement", label: "Reimbursement" },
  { value: "client_advance", label: "Client advance" },
];

type LineDraft = {
  key: string;
  description: string;
  quantity: string;
  unit_price: string;
  line_type: string;
};

function newLine(partial?: Partial<LineDraft>): LineDraft {
  return {
    key: `${Date.now()}-${Math.random().toString(36).slice(2, 7)}`,
    description: "",
    quantity: "1",
    unit_price: "",
    line_type: "professional_fee",
    ...partial,
  };
}

function money(value: string): number {
  const n = Number.parseFloat(value);
  return Number.isFinite(n) ? n : 0;
}

function linesFromInvoice(invoice?: Invoice | null): LineDraft[] {
  if (!invoice?.items?.length) {
    return [newLine({ description: "Professional legal services" })];
  }
  return invoice.items.map((item) =>
    newLine({
      description: item.description,
      quantity: item.quantity ?? "1",
      unit_price: item.unit_price,
      line_type: item.line_type ?? "professional_fee",
    })
  );
}

export interface InvoiceFormProps {
  initial?: Invoice | null;
  defaultClientId?: number | null;
  submitting?: boolean;
  onSubmit: (payload: InvoiceInput) => void;
  onCancel: () => void;
  submitLabel?: string;
}

export function InvoiceForm({
  initial,
  defaultClientId = null,
  submitting,
  onSubmit,
  onCancel,
  submitLabel = "Save draft",
}: InvoiceFormProps) {
  const [clientId, setClientId] = useState<number | null>(initial?.client_id ?? defaultClientId ?? null);
  const [matterId, setMatterId] = useState<number | null>(initial?.matter_id ?? null);
  const [invoiceDate, setInvoiceDate] = useState(
    initial?.invoice_date ?? new Date().toISOString().slice(0, 10)
  );
  const [dueDate, setDueDate] = useState(initial?.due_date ?? "");
  const [notes, setNotes] = useState(initial?.notes ?? "");
  const [discount, setDiscount] = useState(initial?.discount_amount ?? "0");
  const [taxAmount, setTaxAmount] = useState(initial?.tax_amount ?? "");
  const [lines, setLines] = useState<LineDraft[]>(() => linesFromInvoice(initial));

  const preview = useMemo(() => {
    const subtotal = lines.reduce(
      (sum, line) => sum + money(line.quantity) * money(line.unit_price),
      0
    );
    const discountValue = Math.min(Math.max(money(discount), 0), subtotal);
    const taxable = Math.max(subtotal - discountValue, 0);
    const tax = taxAmount.trim() === "" ? 0 : Math.max(money(taxAmount), 0);
    return {
      subtotal,
      discount: discountValue,
      taxable,
      tax,
      total: taxable + tax,
    };
  }, [lines, discount, taxAmount]);

  function updateLine(key: string, patch: Partial<LineDraft>) {
    setLines((prev) => prev.map((line) => (line.key === key ? { ...line, ...patch } : line)));
  }

  function handleSubmit(event: React.FormEvent) {
    event.preventDefault();
    const items: InvoiceItem[] = lines
      .filter((line) => line.description.trim() && money(line.unit_price) >= 0)
      .map((line) => ({
        description: line.description.trim(),
        quantity: line.quantity || "1",
        unit_price: line.unit_price || "0",
        line_type: line.line_type,
      }));

    if (!items.length) return;

    onSubmit({
      client_id: clientId,
      matter_id: matterId,
      invoice_date: invoiceDate || null,
      due_date: dueDate || null,
      notes: notes.trim() || null,
      discount_amount: discount || "0",
      tax_amount: taxAmount.trim() === "" ? null : taxAmount,
      items,
    });
  }

  return (
    <form onSubmit={handleSubmit} className="space-y-6">
      <Card>
        <CardHeader>
          <CardTitle className="text-base">Basic information</CardTitle>
        </CardHeader>
        <CardContent className="grid gap-4 sm:grid-cols-2">
          <div className="space-y-2">
            <Label>Invoice date</Label>
            <Input type="date" value={invoiceDate} onChange={(e) => setInvoiceDate(e.target.value)} />
          </div>
          <div className="space-y-2">
            <Label>Due date</Label>
            <Input type="date" value={dueDate} onChange={(e) => setDueDate(e.target.value)} />
          </div>
          <div className="space-y-2 sm:col-span-2">
            <Label>Client</Label>
            <ClientSelector
              value={clientId}
              onChange={(id) => {
                setClientId(id);
                setMatterId(null);
              }}
            />
          </div>
          <div className="space-y-2 sm:col-span-2">
            <Label>Matter / case</Label>
            <MatterSelector
              value={matterId}
              clientId={clientId ?? undefined}
              onChange={(id) => setMatterId(id)}
              placeholder={clientId ? "Select matter…" : "Select a client first (optional)"}
            />
          </div>
          <div className="space-y-2 sm:col-span-2">
            <Label>Notes</Label>
            <Textarea
              value={notes}
              onChange={(e) => setNotes(e.target.value)}
              placeholder="Internal billing notes or invoice narrative"
              rows={3}
            />
          </div>
        </CardContent>
      </Card>

      <Card>
        <CardHeader className="flex flex-row items-center justify-between">
          <CardTitle className="text-base">Invoice items</CardTitle>
          <Button
            type="button"
            size="sm"
            variant="outline"
            onClick={() => setLines((prev) => [...prev, newLine()])}
          >
            <Plus className="mr-1 h-4 w-4" />
            Add line
          </Button>
        </CardHeader>
        <CardContent className="space-y-4">
          <div className="flex flex-wrap gap-2">
            {SERVICE_PRESETS.map((preset) => (
              <button
                key={preset}
                type="button"
                className="rounded-full border border-border bg-warm-secondary/40 px-3 py-1 text-xs text-body hover:border-antique-gold hover:text-heading"
                onClick={() =>
                  setLines((prev) => {
                    const blank = prev.find((l) => !l.description.trim());
                    if (blank) {
                      return prev.map((l) =>
                        l.key === blank.key ? { ...l, description: preset } : l
                      );
                    }
                    return [...prev, newLine({ description: preset })];
                  })
                }
              >
                {preset}
              </button>
            ))}
          </div>

          {lines.map((line, index) => (
            <div
              key={line.key}
              className="grid gap-3 rounded-lg border border-border bg-warm-secondary/20 p-4 sm:grid-cols-12"
            >
              <div className="space-y-2 sm:col-span-5">
                <Label>Description</Label>
                <Input
                  value={line.description}
                  onChange={(e) => updateLine(line.key, { description: e.target.value })}
                  placeholder={`Line ${index + 1}`}
                  required
                />
              </div>
              <div className="space-y-2 sm:col-span-2">
                <Label>Qty</Label>
                <Input
                  type="number"
                  min="0"
                  step="0.01"
                  value={line.quantity}
                  onChange={(e) => updateLine(line.key, { quantity: e.target.value })}
                />
              </div>
              <div className="space-y-2 sm:col-span-2">
                <Label htmlFor={`invoice-rate-${line.key}`}>Rate (₹)</Label>
                <Input
                  id={`invoice-rate-${line.key}`}
                  type="number"
                  min="0"
                  step="0.01"
                  value={line.unit_price}
                  onChange={(e) => updateLine(line.key, { unit_price: e.target.value })}
                  required
                />
              </div>
              <div className="space-y-2 sm:col-span-2">
                <Label>Type</Label>
                <Select
                  value={line.line_type}
                  onValueChange={(value) => updateLine(line.key, { line_type: value })}
                >
                  <SelectTrigger>
                    <SelectValue />
                  </SelectTrigger>
                  <SelectContent>
                    {LINE_TYPES.map((type) => (
                      <SelectItem key={type.value} value={type.value}>
                        {type.label}
                      </SelectItem>
                    ))}
                  </SelectContent>
                </Select>
              </div>
              <div className="flex items-end justify-between gap-2 sm:col-span-1 sm:flex-col sm:items-stretch">
                <p className="text-sm tabular-nums text-heading sm:pt-6">
                  {formatInr(money(line.quantity) * money(line.unit_price))}
                </p>
                <Button
                  type="button"
                  size="icon"
                  variant="ghost"
                  disabled={lines.length === 1}
                  onClick={() => setLines((prev) => prev.filter((l) => l.key !== line.key))}
                  aria-label="Remove line"
                >
                  <Trash2 className="h-4 w-4 text-muted" />
                </Button>
              </div>
            </div>
          ))}
        </CardContent>
      </Card>

      <Card>
        <CardHeader>
          <CardTitle className="text-base">Totals preview</CardTitle>
        </CardHeader>
        <CardContent className="grid gap-4 sm:grid-cols-2">
          <div className="space-y-2">
            <Label>Discount (₹)</Label>
            <Input
              type="number"
              min="0"
              step="0.01"
              value={discount}
              onChange={(e) => setDiscount(e.target.value)}
            />
          </div>
          <div className="space-y-2">
            <Label>Tax / GST amount (₹, optional)</Label>
            <Input
              type="number"
              min="0"
              step="0.01"
              value={taxAmount}
              onChange={(e) => setTaxAmount(e.target.value)}
              placeholder="Leave blank to use chamber tax settings on save"
            />
            <p className="text-xs text-muted">
              Tax treatment is chamber-configurable. Do not assume GST applies to every service.
            </p>
          </div>
          <div className="space-y-2 rounded-lg border border-border bg-card p-4 sm:col-span-2">
            <Row label="Subtotal" value={formatInr(preview.subtotal)} />
            <Row label="Discount" value={formatInr(preview.discount)} />
            <Row label="Taxable" value={formatInr(preview.taxable)} />
            <Row label="Tax / GST" value={formatInr(preview.tax)} />
            <Row label="Grand total" value={formatInr(preview.total)} bold />
            <p className="pt-2 text-xs text-muted">
              Preview only — InvoiceService recalculates and remains authoritative.
            </p>
          </div>
        </CardContent>
      </Card>

      <div className="flex flex-wrap justify-end gap-2">
        <Button type="button" variant="outline" onClick={onCancel} disabled={submitting}>
          Cancel
        </Button>
        <Button
          type="submit"
          disabled={submitting}
          className="bg-antique-gold text-white hover:bg-hover-gold"
        >
          {submitting ? "Saving…" : submitLabel}
        </Button>
      </div>
    </form>
  );
}

function Row({
  label,
  value,
  bold,
}: {
  label: string;
  value: string;
  bold?: boolean;
}) {
  return (
    <div className="flex items-center justify-between text-sm">
      <span className="text-muted">{label}</span>
      <span className={bold ? "text-lg font-semibold tabular-nums text-heading" : "tabular-nums text-heading"}>
        {value}
      </span>
    </div>
  );
}
