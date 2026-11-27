<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FeeEntryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'matter_id' => $this->matter_id,
            'hearing_id' => $this->hearing_id,
            'fee_agreement_id' => $this->fee_agreement_id,
            'description' => $this->description,
            'amount' => (string) $this->amount,
            'entry_date' => $this->entry_date?->toDateString(),
            'recorded_by' => $this->recorded_by,
            'matter' => $this->whenLoaded('matter', fn () => $this->matter?->only(['id', 'title', 'matter_number'])),
            'hearing' => $this->whenLoaded('hearing', fn () => $this->hearing?->only(['id', 'scheduled_at', 'hearing_type'])),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}