<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CourtCasePartyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'court_case_id' => $this->court_case_id,
            'party_id' => $this->party_id,
            'party_name' => $this->party_name,
            'side' => $this->side,
            'advocate_name' => $this->advocate_name,
            'notes' => $this->notes,
            'party' => PartyResource::make($this->whenLoaded('party')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
