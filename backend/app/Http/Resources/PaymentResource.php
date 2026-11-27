<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'payment_number' => $this->payment_number,
            'receipt_number' => $this->receipt_number,
            'client_id' => $this->client_id,
            'amount' => (string) $this->amount,
            'unallocated_amount' => (string) $this->unallocated_amount,
            'payment_date' => $this->payment_date?->toDateString(),
            'payment_method' => $this->payment_method,
            'reference' => $this->reference,
            'notes' => $this->notes,
            'receipt_metadata' => $this->receipt_metadata,
            'client' => $this->whenLoaded('client', fn () => $this->client?->only(['id', 'name'])),
            'allocations' => PaymentAllocationResource::collection($this->whenLoaded('allocations')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}