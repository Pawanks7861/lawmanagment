"use client";

import { useEffect, useState } from "react";
import { useMutation, useQueryClient } from "@tanstack/react-query";
import { toast } from "sonner";
import { FormDrawer } from "@/components/shared/FormDrawer";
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
import { Textarea } from "@/components/ui/textarea";
import { createPayment } from "@/lib/api/finance";
import { toastTransitionError } from "@/lib/api/transition-errors";
import { formatInr } from "@/lib/utils";
import type { Invoice } from "@/types/api";

const PAYMENT_METHODS = [
  { value: "cash", label: "Cash" },
  { value: "upi", label: "UPI" },
  { value: "bank_transfer", label: "Bank Transfer / NEFT / RTGS / IMPS" },
  { value: "cheque", label: "Cheque" },
  { value: "other", label: "Other" },
];

interface RecordPaymentDrawerProps {
  invoice: Invoice;
  open: boolean;
  onOpenChange: (open: boolean) => void;
}

export function RecordPaymentDrawer({
  invoice,
  open,
  onOpenChange,
}: RecordPaymentDrawerProps) {
  const queryClient = useQueryClient();
  const outstanding = Number.parseFloat(invoice.outstanding_amount || "0");
  const [amount, setAmount] = useState(invoice.outstanding_amount || "");
  const [paymentDate, setPaymentDate] = useState(new Date().toISOString().slice(0, 10));
  const [method, setMethod] = useState("upi");
  const [reference, setReference] = useState("");
  const [notes, setNotes] = useState("");

  useEffect(() => {
    if (open) {
      setAmount(invoice.outstanding_amount || "");
      setPaymentDate(new Date().toISOString().slice(0, 10));
      setReference("");
      setNotes("");
    }
  }, [open, invoice.outstanding_amount]);

  const mutation = useMutation({
    mutationFn: () => {
      const value = Number.parseFloat(amount);
      if (!Number.isFinite(value) || value <= 0) {
        throw new Error("Amount must be greater than zero.");
      }
      if (value > outstanding + 0.0001) {
        throw new Error("Amount cannot exceed the outstanding balance.");
      }
      return createPayment({
        client_id: invoice.client_id,
        amount: value.toFixed(2),
        payment_date: paymentDate,
        payment_method: method,
        reference: reference.trim() || null,
        notes: notes.trim() || null,
        allocations: [{ invoice_id: invoice.id, amount: value.toFixed(2) }],
      });
    },
    onSuccess: (payment) => {
      toast.success(`Payment ${payment.payment_number} recorded`);
      queryClient.invalidateQueries({ queryKey: ["invoice", String(invoice.id)] });
      queryClient.invalidateQueries({ queryKey: ["invoices"] });
      queryClient.invalidateQueries({ queryKey: ["payments"] });
      onOpenChange(false);
    },
    onError: (err: Error) => toast.error(toastTransitionError(err)),
  });

  return (
    <FormDrawer
      open={open}
      onOpenChange={onOpenChange}
      title="Record payment"
      description={`Invoice ${invoice.invoice_number}`}
      footer={
        <div className="flex justify-end gap-2 border-t border-border px-6 py-4">
          <Button variant="outline" onClick={() => onOpenChange(false)} disabled={mutation.isPending}>
            Cancel
          </Button>
          <Button
            className="bg-antique-gold text-white hover:bg-hover-gold"
            disabled={mutation.isPending}
            onClick={() => mutation.mutate()}
          >
            {mutation.isPending ? "Saving…" : "Record payment"}
          </Button>
        </div>
      }
    >
      <div className="space-y-4 px-6 py-4">
        <ReadOnly label="Client" value={invoice.client?.name ?? "—"} />
        <ReadOnly label="Total invoice" value={formatInr(invoice.total_amount)} />
        <ReadOnly label="Already received" value={formatInr(invoice.amount_paid)} />
        <ReadOnly label="Outstanding" value={formatInr(invoice.outstanding_amount)} />

        <div className="space-y-2">
          <Label>Payment date</Label>
          <Input type="date" value={paymentDate} onChange={(e) => setPaymentDate(e.target.value)} />
        </div>
        <div className="space-y-2">
          <Label>Amount received (₹)</Label>
          <Input
            type="number"
            min="0.01"
            step="0.01"
            max={outstanding}
            value={amount}
            onChange={(e) => setAmount(e.target.value)}
          />
        </div>
        <div className="space-y-2">
          <Label>Payment method</Label>
          <Select value={method} onValueChange={setMethod}>
            <SelectTrigger>
              <SelectValue />
            </SelectTrigger>
            <SelectContent>
              {PAYMENT_METHODS.map((item) => (
                <SelectItem key={item.value} value={item.value}>
                  {item.label}
                </SelectItem>
              ))}
            </SelectContent>
          </Select>
        </div>
        <div className="space-y-2">
          <Label>Transaction / reference number</Label>
          <Input
            value={reference}
            onChange={(e) => setReference(e.target.value)}
            placeholder="UPI ref / cheque no. / UTR"
          />
        </div>
        <div className="space-y-2">
          <Label>Remarks</Label>
          <Textarea value={notes} onChange={(e) => setNotes(e.target.value)} rows={3} />
        </div>
      </div>
    </FormDrawer>
  );
}

function ReadOnly({ label, value }: { label: string; value: string }) {
  return (
    <div className="rounded-md border border-border bg-warm-secondary/30 px-3 py-2">
      <p className="text-xs text-muted">{label}</p>
      <p className="text-sm font-medium text-heading">{value}</p>
    </div>
  );
}
