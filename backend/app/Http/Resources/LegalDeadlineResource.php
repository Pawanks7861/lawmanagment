<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LegalDeadlineResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'matter_id' => $this->matter_id,
            'title' => $this->title,
            'description' => $this->description,
            'due_date' => $this->due_date?->toDateString(),
            'deadline_type' => $this->deadline_type,
            'basis' => $this->basis,
            'source' => $this->source,
            'verification_status' => $this->verification_status,
            'status' => $this->status,
            'assigned_to' => $this->assigned_to,
            'matter' => MatterResource::make($this->whenLoaded('matter')),
        ];
    }
}