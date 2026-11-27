<?php

namespace App\Http\Resources;

use App\Support\StateMachine\EnumValue;
use App\Support\StateMachine\ResourceAvailableActions;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TaskResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'matter_id' => $this->matter_id,
            'hearing_id' => $this->hearing_id,
            'title' => $this->title,
            'description' => $this->description,
            'assigned_to' => $this->assigned_to,
            'created_by' => $this->created_by,
            'priority' => $this->priority,
            'status' => EnumValue::stringify($this->status),
            'available_actions' => ResourceAvailableActions::forTask($this->resource, $request->user()),
            'due_date' => $this->due_date?->toDateString(),
            'assignee' => $this->whenLoaded('assignee', fn () => [
                'id' => $this->assignee?->id,
                'name' => $this->assignee?->name,
            ]),
            'matter' => MatterResource::make($this->whenLoaded('matter')),
            'checklists' => TaskChecklistResource::collection($this->whenLoaded('checklists')),
            'comments' => TaskCommentResource::collection($this->whenLoaded('comments')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}