<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CourtCaseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $nextHearing = null;
        if ($this->relationLoaded('hearings')) {
            $hearing = $this->hearings->sortBy('scheduled_at')->first();
            if ($hearing) {
                $nextHearing = [
                    'id' => $hearing->id,
                    'scheduled_at' => $hearing->scheduled_at?->toIso8601String(),
                    'title' => $hearing->title,
                    'status' => $hearing->status instanceof \BackedEnum
                        ? $hearing->status->value
                        : (string) $hearing->status,
                ];
            }
        }

        return [
            'id' => $this->id,
            'chamber_id' => $this->chamber_id,
            'matter_id' => $this->matter_id,
            'court_id' => $this->court_id,
            'case_number' => $this->case_number,
            'cnr_number' => $this->cnr_number,
            'title' => $this->title,
            'case_type' => $this->case_type,
            'status' => $this->status,
            'filing_date' => $this->filing_date?->format('Y-m-d'),
            'court' => CourtResource::make($this->whenLoaded('court')),
            'matter' => $this->whenLoaded('matter', function () {
                return [
                    'id' => $this->matter?->id,
                    'title' => $this->matter?->title,
                    'matter_number' => $this->matter?->matter_number,
                    'client_id' => $this->matter?->client_id,
                    'client' => $this->matter?->relationLoaded('client')
                        ? $this->matter?->client?->only(['id', 'name'])
                        : null,
                    'assigned_advocate' => $this->matter?->relationLoaded('assignedAdvocate')
                        ? $this->matter?->assignedAdvocate?->only(['id', 'name'])
                        : null,
                ];
            }),
            'next_hearing' => $nextHearing,
            'parties' => CourtCasePartyResource::collection($this->whenLoaded('parties')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
