<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CauseListEntryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'cause_list_id' => $this->cause_list_id,
            'court_case_id' => $this->court_case_id,
            'case_number' => $this->case_number,
            'cnr_number' => $this->cnr_number,
            'advocate_id' => $this->advocate_id,
            'serial_number' => $this->serial_number,
            'item_number' => $this->item_number,
            'remarks' => $this->remarks,
            'match_status' => $this->match_status,
            'matched_at' => $this->matched_at?->toIso8601String(),
            'court_case' => CourtCaseResource::make($this->whenLoaded('courtCase')),
        ];
    }
}