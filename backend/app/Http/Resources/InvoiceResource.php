<?php

namespace App\Http\Resources;

use App\Support\StateMachine\EnumValue;
use App\Support\StateMachine\ResourceAvailableActions;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InvoiceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'invoice_number' => $this->invoice_number,
            'client_id' => $this->client_id,
            'matter_id' => $this->matter_id,
            'invoice_date' => $this->invoice_date?->toDateString(),
            'due_date' => $this->due_date?->toDateString(),
            'subtotal' => (string) $this->subtotal,
            'discount_amount' => (string) $this->discount_amount,
            'tax_amount' => (string) $this->tax_amount,
            'total_amount' => (string) $this->total_amount,
            'amount_paid' => (string) $this->amount_paid,
            'outstanding_amount' => (string) $this->outstanding_amount,
            'currency' => $this->currency,
            'status' => EnumValue::stringify($this->status),
            'available_actions' => ResourceAvailableActions::forInvoice($this->resource, $request->user()),
            'notes' => $this->notes,
            'void_reason' => $this->void_reason,
            'finalized_at' => $this->finalized_at?->toIso8601String(),
            'voided_at' => $this->voided_at?->toIso8601String(),
            'client' => $this->whenLoaded('client', fn () => $this->client?->only(['id', 'name', 'client_number'])),
            'matter' => $this->whenLoaded('matter', fn () => $this->matter?->only(['id', 'title', 'matter_number'])),
            'items' => InvoiceItemResource::collection($this->whenLoaded('items')),
            'payment_allocations' => $this->whenLoaded('paymentAllocations', function () {
                return $this->paymentAllocations->map(fn ($allocation) => [
                    'id' => $allocation->id,
                    'amount' => (string) $allocation->amount,
                    'payment_id' => $allocation->payment_id,
                    'payment' => $allocation->relationLoaded('payment') && $allocation->payment
                        ? [
                            'id' => $allocation->payment->id,
                            'payment_number' => $allocation->payment->payment_number,
                            'receipt_number' => $allocation->payment->receipt_number,
                            'payment_date' => $allocation->payment->payment_date?->toDateString(),
                            'payment_method' => $allocation->payment->payment_method,
                            'reference' => $allocation->payment->reference,
                        ]
                        : null,
                ]);
            }),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}