<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CauseListResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'court_id' => $this->court_id,
            'advocate_id' => $this->advocate_id,
            'list_date' => $this->list_date?->toDateString(),
            'source' => $this->source,
            'source_type' => $this->source_type,
            'verified' => (bool) $this->verified,
            'verified_at' => $this->verified_at?->toIso8601String(),
            'notes' => $this->notes,
            'court' => CourtResource::make($this->whenLoaded('court')),
            'entries' => CauseListEntryResource::collection($this->whenLoaded('entries')),
            'entry_count' => $this->when(isset($this->entries_count), $this->entries_count),
        ];
    }
}