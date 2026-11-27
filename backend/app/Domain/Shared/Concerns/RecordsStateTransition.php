<?php

namespace App\Domain\Shared\Concerns;

use App\Domain\Shared\DTO\TransitionContext;
use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

trait RecordsStateTransition
{
    protected function recordStateTransition(
        Model $model,
        string $field,
        string $from,
        string $to,
        TransitionContext $context,
    ): void {
        $chamberId = $model->getAttribute('chamber_id') ?? null;

        AuditLog::create([
            'chamber_id' => $chamberId,
            'user_id' => $context->userId,
            'event' => 'state_transition',
            'auditable_type' => $model::class,
            'auditable_id' => $model->getKey(),
            'old_values' => [$field => $from],
            'new_values' => [
                $field => $to,
                'reason' => $context->reason,
                'source' => $context->source,
                'metadata' => $context->metadata ?: null,
            ],
            'ip_address' => request()?->ip(),
        ]);
    }
}