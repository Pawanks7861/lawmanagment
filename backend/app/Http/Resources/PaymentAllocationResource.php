<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentAllocationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'payment_id' => $this->payment_id,
            'invoice_id' => $this->invoice_id,
            'amount' => (string) $this->amount,
            'invoice' => $this->whenLoaded('invoice', fn () => $this->invoice?->only(['id', 'invoice_number', 'status'])),
        ];
    }
}