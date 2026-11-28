<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CourtResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'chamber_id' => $this->chamber_id,
            'name' => $this->name,
            'court_type' => $this->court_type,
            'city' => $this->city,
            'state' => $this->state,
            'is_active' => $this->is_active,
        ];
    }
}