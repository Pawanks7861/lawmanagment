<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClientResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'chamber_id' => $this->chamber_id,
            'client_number' => $this->client_number,
            'client_type' => $this->client_type,
            'name' => $this->name,
            'contact_person' => $this->contact_person,
            'mobile' => $this->mobile,
            'alt_mobile' => $this->alt_mobile,
            'email' => $this->email,
            'address' => $this->address,
            'city' => $this->city,
            'state' => $this->state,
            'district' => $this->district,
            'pin_code' => $this->pin_code,
            'country' => $this->country,
            'preferred_language' => $this->preferred_language,
            'identification_details' => $this->identification_details,
            'notes' => $this->notes,
            'onboarding_status' => $this->onboarding_status,
            'assigned_advocate_id' => $this->assigned_advocate_id,
            'assigned_advocate' => $this->whenLoaded('assignedAdvocate', fn () => [
                'id' => $this->assignedAdvocate->id,
                'name' => $this->assignedAdvocate->name,
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'deleted_at' => $this->deleted_at?->toIso8601String(),
        ];
    }
}