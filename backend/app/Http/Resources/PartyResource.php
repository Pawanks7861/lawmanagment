<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PartyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'chamber_id' => $this->chamber_id,
            'name' => $this->name,
            'party_type' => $this->party_type,
            'contact_person' => $this->contact_person,
            'mobile' => $this->mobile,
            'email' => $this->email,
            'address' => $this->address,
            'city' => $this->city,
            'state' => $this->state,
            'metadata' => $this->metadata,
        ];
    }
}