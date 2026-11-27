<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FeeAgreementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'matter_id' => $this->matter_id,
            'title' => $this->title,
            'agreement_type' => $this->agreement_type,
            'amount' => (string) $this->amount,
            'currency' => $this->currency,
            'terms' => $this->terms,
            'effective_from' => $this->effective_from?->toDateString(),
            'status' => $this->status,
            'matter' => $this->whenLoaded('matter', fn () => $this->matter?->only(['id', 'title', 'matter_number'])),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}