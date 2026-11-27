<?php

namespace App\Http\Resources;

use App\Support\DocumentCategories;
use App\Support\StateMachine\EnumValue;
use App\Support\StateMachine\ResourceAvailableActions;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GeneratedDocumentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'document_template_id' => $this->document_template_id,
            'matter_id' => $this->matter_id,
            'title' => $this->title,
            'status' => EnumValue::stringify($this->status),
            'available_actions' => ResourceAvailableActions::forGeneratedDocument($this->resource, $request->user()),
            'body' => $this->body,
            'context' => $this->context,
            'template_disclaimer' => DocumentCategories::TEMPLATE_DISCLAIMER,
            'matter' => $this->whenLoaded('matter', function () {
                return [
                    'id' => $this->matter?->id,
                    'title' => $this->matter?->title,
                    'matter_number' => $this->matter?->matter_number,
                    'client' => $this->matter?->relationLoaded('client')
                        ? $this->matter?->client?->only(['id', 'name', 'client_number'])
                        : null,
                ];
            }),
            'template' => $this->whenLoaded('template', fn () => $this->template?->only(['id', 'name', 'template_type'])),
            'generator' => $this->whenLoaded('generator', fn () => $this->generator?->only(['id', 'name'])),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
