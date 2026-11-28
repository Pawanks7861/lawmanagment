<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MatterPartyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'matter_id' => $this->matter_id,
            'party_id' => $this->party_id,
            'side' => $this->side,
            'party' => PartyResource::make($this->whenLoaded('party')),
        ];
    }
}