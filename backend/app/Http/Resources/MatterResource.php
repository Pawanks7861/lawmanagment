<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MatterResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'chamber_id' => $this->chamber_id,
            'matter_number' => $this->matter_number,
            'title' => $this->title,
            'client_id' => $this->client_id,
            'category_id' => $this->category_id,
            'description' => $this->description,
            'assigned_advocate_id' => $this->assigned_advocate_id,
            'opened_date' => $this->opened_date?->format('Y-m-d'),
            'priority' => $this->priority,
            'stage' => $this->stage,
            'status' => $this->status,
            'fee_arrangement' => $this->fee_arrangement,
            'confidentiality' => $this->confidentiality,
            'client' => ClientResource::make($this->whenLoaded('client')),
            'category' => MatterCategoryResource::make($this->whenLoaded('category')),
            'assigned_advocate' => $this->whenLoaded('assignedAdvocate', fn () => [
                'id' => $this->assignedAdvocate->id,
                'name' => $this->assignedAdvocate->name,
            ]),
            'assignments' => MatterAssignmentResource::collection($this->whenLoaded('assignments')),
            'matter_parties' => MatterPartyResource::collection($this->whenLoaded('matterParties')),
            'notes' => MatterNoteResource::collection($this->whenLoaded('notes')),
            'court_cases' => CourtCaseResource::collection($this->whenLoaded('courtCases')),
            'events' => MatterEventResource::collection($this->whenLoaded('events')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'deleted_at' => $this->deleted_at?->toIso8601String(),
        ];
    }
}