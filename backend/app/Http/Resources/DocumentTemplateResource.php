<?php

namespace App\Http\Resources;

use App\Support\DocumentCategories;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DocumentTemplateResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'template_type' => $this->template_type,
            'body' => $this->body,
            'variables' => $this->variables,
            'is_active' => $this->is_active,
            'template_disclaimer' => DocumentCategories::TEMPLATE_DISCLAIMER,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}