<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InvoiceItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'description' => $this->description,
            'line_type' => $this->line_type,
            'quantity' => (string) $this->quantity,
            'unit_price' => (string) $this->unit_price,
            'amount' => (string) $this->amount,
            'sort_order' => $this->sort_order,
        ];
    }
}