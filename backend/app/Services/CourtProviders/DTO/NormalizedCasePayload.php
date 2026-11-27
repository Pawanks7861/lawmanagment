<?php

namespace App\Services\CourtProviders\DTO;

class NormalizedCasePayload
{
    /**
     * @param  list<array<string, mixed>>  $hearings
     * @param  list<array<string, mixed>>  $orders
     * @param  list<array<string, mixed>>  $parties
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public readonly string $externalId,
        public readonly ?string $caseNumber = null,
        public readonly ?string $cnrNumber = null,
        public readonly ?string $title = null,
        public readonly ?string $status = null,
        public readonly ?string $stage = null,
        public readonly ?string $courtName = null,
        public readonly ?string $bench = null,
        public readonly ?string $courtroom = null,
        public readonly ?string $judge = null,
        public readonly ?string $nextHearingAt = null,
        public readonly array $hearings = [],
        public readonly array $orders = [],
        public readonly array $parties = [],
        public readonly ?string $sourceUpdatedAt = null,
        public readonly bool $isTestData = false,
        public readonly string $provenance = 'unverified_external',
        public readonly array $raw = [],
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'external_id' => $this->externalId,
            'case_number' => $this->caseNumber,
            'cnr_number' => $this->cnrNumber,
            'title' => $this->title,
            'status' => $this->status,
            'stage' => $this->stage,
            'court_name' => $this->courtName,
            'bench' => $this->bench,
            'courtroom' => $this->courtroom,
            'judge' => $this->judge,
            'next_hearing_at' => $this->nextHearingAt,
            'hearings' => $this->hearings,
            'orders' => $this->orders,
            'parties' => $this->parties,
            'source_updated_at' => $this->sourceUpdatedAt,
            'is_test_data' => $this->isTestData,
            'provenance' => $this->provenance,
        ];
    }
}
