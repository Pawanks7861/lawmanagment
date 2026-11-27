<?php

namespace App\Domain\Document\Services;

use App\Domain\Document\Enums\PhysicalFileStatus;
use App\Domain\Shared\Concerns\RecordsStateTransition;
use App\Domain\Shared\DTO\TransitionContext;
use App\Domain\Shared\Support\AssertTransition;
use App\Models\PhysicalFile;
use App\Models\PhysicalFileMovement;
use Illuminate\Validation\ValidationException;

class PhysicalFileTransitionService
{
    use RecordsStateTransition;

    /** @var array<string, list<string>> */
    private const MAP = [
        'in_office' => ['checked_out', 'missing', 'archived'],
        'checked_out' => ['in_office', 'missing', 'archived'],
        'missing' => ['in_office', 'archived'],
        'archived' => ['in_office'],
    ];

    public function transition(PhysicalFile $file, PhysicalFileStatus $to, TransitionContext $context): PhysicalFile
    {
        $from = $this->current($file);

        if ($from === $to) {
            if ($to === PhysicalFileStatus::CheckedOut) {
                throw ValidationException::withMessages([
                    'status' => ['This physical file is already checked out.'],
                ]);
            }

            return $file;
        }

        AssertTransition::assert('physical_file', $from->value, $to->value, self::MAP);

        $previousLocation = $file->location;

        $file->update(['status' => $to->value]);
        $this->recordStateTransition($file, 'status', $from->value, $to->value, $context);

        if ($to === PhysicalFileStatus::CheckedOut) {
            $this->recordCheckoutMovement($file, $context, $previousLocation);
        }

        return $file->fresh();
    }

    public function checkout(PhysicalFile $file, TransitionContext $context): PhysicalFile
    {
        return $this->transition($file, PhysicalFileStatus::CheckedOut, $context);
    }

    public function current(PhysicalFile $file): PhysicalFileStatus
    {
        $raw = $file->status;

        if ($raw instanceof PhysicalFileStatus) {
            return $raw;
        }

        return PhysicalFileStatus::fromStorage((string) $raw);
    }

  /** @return list<string> */
    public function allowedNext(PhysicalFile $file): array
    {
        return self::MAP[$this->current($file)->value] ?? [];
    }

    private function recordCheckoutMovement(PhysicalFile $file, TransitionContext $context, ?string $fromLocation): void
    {
        $toLocation = (string) ($context->metadata['to_location'] ?? 'checked_out');
        if ($toLocation === '') {
            $toLocation = 'checked_out';
        }

        PhysicalFileMovement::create([
            'chamber_id' => $file->chamber_id,
            'physical_file_id' => $file->id,
            'from_location' => $fromLocation,
            'to_location' => $toLocation,
            'moved_by' => $context->userId,
            'moved_at' => now(),
            'notes' => $context->reason,
        ]);

        $file->update(['location' => $toLocation]);
    }
}