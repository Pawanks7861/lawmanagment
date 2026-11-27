<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MatterExpenseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'matter_id' => $this->matter_id,
            'description' => $this->description,
            'amount' => (string) $this->amount,
            'expense_date' => $this->expense_date?->toDateString(),
            'category' => $this->category,
            'billable' => $this->billable,
            'matter' => $this->whenLoaded('matter', fn () => $this->matter?->only(['id', 'title', 'matter_number'])),
        ];
    }
}