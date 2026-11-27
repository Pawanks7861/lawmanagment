<?php

namespace App\Services;

use App\Models\CourtCase;
use Illuminate\Support\Collection;

class CourtCaseService
{
    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function compositeUniquenessWarnings(int $chamberId, ?int $courtId, string $caseNumber, ?int $excludeId = null): Collection
    {
        if (! $courtId) {
            return collect();
        }

        $query = CourtCase::withoutGlobalScopes()
            ->where('chamber_id', $chamberId)
            ->where('court_id', $courtId)
            ->where('case_number', $caseNumber);

        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        return $query->get()->map(fn (CourtCase $case) => [
            'court_case_id' => $case->id,
            'matter_id' => $case->matter_id,
            'case_number' => $case->case_number,
            'cnr_number' => $case->cnr_number,
            'message' => 'Another record uses the same court and case number in this chamber.',
        ]);
    }
}