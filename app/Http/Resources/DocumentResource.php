<?php

namespace App\Http\Resources;

use App\Support\StateMachine\EnumValue;
use App\Support\StateMachine\ResourceAvailableActions;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DocumentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'matter_id' => $this->matter_id,
            'title' => $this->title,
            'description' => $this->description,
            'category' => $this->category,
            'document_type' => $this->document_type,
            'original_filename' => $this->original_filename,
            'mime_type' => $this->mime_type,
            'file_size' => $this->file_size,
            'scan_status' => EnumValue::stringify($this->scan_status),
            'available_actions' => ResourceAvailableActions::forDocument($this->resource, $request->user()),
            'uploaded_by' => $this->whenLoaded('uploader', fn () => [
                'id' => $this->uploader->id,
                'name' => $this->uploader->name,
            ]),
            'versions_count' => $this->whenCounted('versions'),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'deleted_at' => $this->deleted_at,
        ];
    }
}