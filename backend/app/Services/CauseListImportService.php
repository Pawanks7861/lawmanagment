<?php

namespace App\Services;

use App\Models\CauseList;
use App\Models\CauseListEntry;
use App\Models\CourtCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CauseListImportService
{
    /**
     * @param  array<string, string|null>|null  $columnMap
     * @return array{rows: list<array<string, mixed>>, headers: list<string>, fingerprint: string}
     */
    public function parseUploadedFile(UploadedFile $file, ?array $columnMap = null): array
    {
        $extension = strtolower($file->getClientOriginalExtension() ?: '');
        if (! in_array($extension, ['csv', 'txt'], true)) {
            throw ValidationException::withMessages([
                'file' => 'Only CSV/TXT uploads are supported. Convert XLSX to CSV before import.',
            ]);
        }

        $raw = file($file->getRealPath(), FILE_IGNORE_NEW_LINES);
        if ($raw === false || count($raw) < 2) {
            throw ValidationException::withMessages([
                'file' => 'The uploaded file is empty or has no data rows.',
            ]);
        }

        $delimiter = str_contains($raw[0], ';') && ! str_contains($raw[0], ',') ? ';' : ',';
        $headers = str_getcsv(array_shift($raw), $delimiter);
        $headers = array_map(fn ($h) => $this->normalizeHeader((string) $h), $headers);

        $map = $this->resolveColumnMap($headers, $columnMap);
        $rows = [];

        foreach ($raw as $line) {
            if (trim($line) === '') {
                continue;
            }
            $cols = str_getcsv($line, $delimiter);
            $assoc = [];
            foreach ($headers as $i => $header) {
                $assoc[$header] = isset($cols[$i]) ? trim((string) $cols[$i]) : '';
            }
            $mapped = $this->mapRow($assoc, $map);
            if ($mapped['case_number'] === '' && $mapped['cnr_number'] === '') {
                continue;
            }
            $rows[] = [
                'raw' => $assoc,
                'mapped' => $mapped,
            ];
        }

        if ($rows === []) {
            throw ValidationException::withMessages([
                'file' => 'No usable case rows were found after mapping.',
            ]);
        }

        return [
            'headers' => $headers,
            'rows' => $rows,
            'fingerprint' => hash('sha256', $file->getClientOriginalName().'|'.md5_file($file->getRealPath())),
            'suggested_map' => $map,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $mappedRows
     * @return array{preview: list<array<string, mixed>>, duplicates: int, matched: int, unmatched: int}
     */
    public function buildPreview(array $mappedRows): array
    {
        $preview = [];
        $duplicates = 0;
        $matched = 0;
        $unmatched = 0;
        $seen = [];

        foreach ($mappedRows as $index => $row) {
            $mapped = $row['mapped'] ?? $row;
            $key = strtolower(($mapped['cnr_number'] ?? '').'|'.($mapped['case_number'] ?? ''));
            $isDuplicate = isset($seen[$key]);
            if ($isDuplicate) {
                $duplicates++;
            } else {
                $seen[$key] = true;
            }

            $case = $this->findCourtCase($mapped['cnr_number'] ?? null, $mapped['case_number'] ?? null);
            if ($case) {
                $matched++;
            } else {
                $unmatched++;
            }

            $warnings = [];
            if ($isDuplicate) {
                $warnings[] = 'Duplicate row in file';
            }
            if (! $case) {
                $warnings[] = 'No matching court case';
            }

            $preview[] = [
                'row' => $index + 1,
                'mapped' => $mapped,
                'duplicate' => $isDuplicate,
                'match_status' => $case ? 'matched' : 'unmatched',
                'matched_court_case' => $case ? [
                    'id' => $case->id,
                    'case_number' => $case->case_number,
                    'cnr_number' => $case->cnr_number,
                    'title' => $case->title,
                    'matter_id' => $case->matter_id,
                ] : null,
                'warnings' => $warnings,
            ];
        }

        return compact('preview', 'duplicates', 'matched', 'unmatched');
    }

    /**
     * @param  list<array<string, mixed>>  $entries
     * @param  array<int, int|null>  $manualMatches  row index => court_case_id
     */
    public function commit(
        int $chamberId,
        ?int $courtId,
        string $listDate,
        string $sourceName,
        string $importKey,
        array $entries,
        array $manualMatches = [],
        ?int $advocateId = null,
    ): CauseList {
        $existing = CauseList::query()
            ->where('chamber_id', $chamberId)
            ->where('import_key', $importKey)
            ->first();

        if ($existing) {
            return $existing->load(['court', 'entries.courtCase']);
        }

        return DB::transaction(function () use ($chamberId, $courtId, $listDate, $sourceName, $importKey, $entries, $manualMatches, $advocateId) {
            $list = CauseList::create([
                'chamber_id' => $chamberId,
                'court_id' => $courtId,
                'advocate_id' => $advocateId,
                'list_date' => $listDate,
                'source' => $sourceName,
                'source_type' => 'file_import',
                'verified' => false,
                'notes' => 'Imported cause list — verification required before relying on court dates.',
                'import_key' => $importKey,
            ]);

            $seen = [];
            foreach ($entries as $index => $mapped) {
                $caseNumber = trim((string) ($mapped['case_number'] ?? ''));
                $cnr = trim((string) ($mapped['cnr_number'] ?? ''));
                if ($caseNumber === '' && $cnr === '') {
                    continue;
                }

                $dupKey = strtolower($cnr.'|'.$caseNumber);
                if (isset($seen[$dupKey])) {
                    continue;
                }
                $seen[$dupKey] = true;

                $manualId = $manualMatches[$index] ?? $manualMatches[(string) $index] ?? null;
                $case = $manualId
                    ? CourtCase::query()->find($manualId)
                    : $this->findCourtCase($cnr ?: null, $caseNumber ?: null);

                CauseListEntry::create([
                    'chamber_id' => $chamberId,
                    'cause_list_id' => $list->id,
                    'court_case_id' => $case?->id,
                    'case_number' => $caseNumber ?: null,
                    'cnr_number' => $cnr ?: null,
                    'advocate_id' => $advocateId,
                    'serial_number' => is_numeric($mapped['serial_number'] ?? null) ? (int) $mapped['serial_number'] : null,
                    'item_number' => ($mapped['item_number'] ?? null) ?: null,
                    'remarks' => ($mapped['remarks'] ?? null) ?: null,
                    'match_status' => $case ? 'matched' : 'unmatched',
                    'matched_at' => $case ? now() : null,
                ]);
            }

            return $list->load(['court', 'entries.courtCase']);
        });
    }

    private function findCourtCase(?string $cnr, ?string $caseNumber): ?CourtCase
    {
        if ($cnr) {
            $case = CourtCase::query()->where('cnr_number', $cnr)->first();
            if ($case) {
                return $case;
            }
        }
        if ($caseNumber) {
            return CourtCase::query()->where('case_number', $caseNumber)->first();
        }

        return null;
    }

    /**
     * @param  list<string>  $headers
     * @param  array<string, string|null>|null  $columnMap
     * @return array<string, string>
     */
    private function resolveColumnMap(array $headers, ?array $columnMap): array
    {
        $defaults = [
            'serial_number' => $this->guessHeader($headers, ['serial_number', 'serial', 'sr_no', 'sno', 's_no']),
            'item_number' => $this->guessHeader($headers, ['item_number', 'item', 'item_no']),
            'case_number' => $this->guessHeader($headers, ['case_number', 'case_no', 'casenumber', 'case']),
            'cnr_number' => $this->guessHeader($headers, ['cnr_number', 'cnr', 'cnr_no']),
            'remarks' => $this->guessHeader($headers, ['remarks', 'purpose', 'notes', 'stage']),
        ];

        foreach ($columnMap ?? [] as $field => $column) {
            if ($column) {
                $defaults[$field] = $this->normalizeHeader((string) $column);
            }
        }

        return array_filter($defaults);
    }

    /**
     * @param  array<string, string>  $assoc
     * @param  array<string, string>  $map
     * @return array<string, string>
     */
    private function mapRow(array $assoc, array $map): array
    {
        $out = [
            'serial_number' => '',
            'item_number' => '',
            'case_number' => '',
            'cnr_number' => '',
            'remarks' => '',
        ];
        foreach ($map as $field => $column) {
            $out[$field] = (string) ($assoc[$column] ?? '');
        }

        return $out;
    }

    /**
     * @param  list<string>  $headers
     * @param  list<string>  $candidates
     */
    private function guessHeader(array $headers, array $candidates): ?string
    {
        foreach ($candidates as $candidate) {
            if (in_array($candidate, $headers, true)) {
                return $candidate;
            }
        }

        return null;
    }

    private function normalizeHeader(string $header): string
    {
        $header = strtolower(trim($header));
        $header = preg_replace('/[^a-z0-9]+/', '_', $header) ?? $header;

        return trim($header, '_');
    }
}
