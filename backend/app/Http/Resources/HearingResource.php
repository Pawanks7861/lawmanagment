<?php

namespace App\Http\Resources;

use App\Support\StateMachine\EnumValue;
use App\Support\StateMachine\ResourceAvailableActions;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class HearingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->purpose ?? $this->hearing_type ?? 'Hearing',
            'matter_id' => $this->matter_id,
            'court_case_id' => $this->court_case_id,
            'court_id' => $this->court_id,
            'hearing_date' => $this->scheduled_at?->toDateString(),
            'hearing_time' => $this->hearing_time ?? $this->scheduled_at?->format('H:i'),
            'approximate_time' => $this->approximate_time,
            'scheduled_at' => $this->scheduled_at?->toIso8601String(),
            'scheduled_time' => $this->hearing_time ?? $this->scheduled_at?->format('H:i'),
            'hearing_type' => $this->hearing_type,
            'status' => EnumValue::stringify($this->status),
            'available_actions' => ResourceAvailableActions::forHearing($this->resource, $request->user()),
            'bench' => $this->bench,
            'courtroom' => $this->courtroom,
            'item_number' => $this->item_number,
            'purpose' => $this->purpose,
            'assigned_advocate_id' => $this->assigned_advocate_id,
            'supporting_advocate_id' => $this->supporting_advocate_id,
            'preparation_status' => EnumValue::stringify($this->preparation_status) ?? 'not_started',
            'preparation_confirmed_at' => $this->preparation_confirmed_at?->toIso8601String(),
            'preparation_confirmed_by' => $this->preparation_confirmed_by,
            'case_brief' => $this->case_brief,
            'listing_status' => EnumValue::stringify($this->listing_status) ?? 'unlisted',
            'remarks' => $this->remarks ?? $this->notes,
            'notes' => $this->notes,
            'court_date_verified' => (bool) $this->court_date_verified,
            'metadata' => $this->metadata,
            'matter' => MatterResource::make($this->whenLoaded('matter')),
            'court' => CourtResource::make($this->whenLoaded('court')),
            'court_case' => CourtCaseResource::make($this->whenLoaded('courtCase')),
            'assigned_advocate' => $this->whenLoaded('assignedAdvocate', fn () => [
                'id' => $this->assignedAdvocate?->id,
                'name' => $this->assignedAdvocate?->name,
            ]),
            'supporting_advocate' => $this->whenLoaded('supportingAdvocate', fn () => [
                'id' => $this->supportingAdvocate?->id,
                'name' => $this->supportingAdvocate?->name,
            ]),
            'assignments' => $this->whenLoaded('assignments'),
            'outcomes' => $this->whenLoaded('outcomes'),
            'histories' => $this->whenLoaded('histories'),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}