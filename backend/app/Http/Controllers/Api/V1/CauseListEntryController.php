<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CauseListEntryResource;
use App\Models\CauseList;
use App\Models\CauseListEntry;
use App\Models\CourtCase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CauseListEntryController extends Controller
{
    public function store(Request $request, CauseList $causeList): JsonResponse
    {
        $data = $request->validate([
            'court_case_id' => ['nullable', 'exists:court_cases,id'],
            'case_number' => ['nullable', 'string', 'max:100'],
            'cnr_number' => ['nullable', 'string', 'max:100'],
            'advocate_id' => ['nullable', 'exists:users,id'],
            'serial_number' => ['nullable', 'integer', 'min:1'],
            'item_number' => ['nullable', 'string', 'max:50'],
            'remarks' => ['nullable', 'string'],
        ]);

        $data['cause_list_id'] = $causeList->id;
        $entry = CauseListEntry::create($data);
        $this->attemptMatch($entry);

        return response()->json(['data' => CauseListEntryResource::make($entry->fresh('courtCase'))], 201);
    }

    public function update(Request $request, CauseListEntry $causeListEntry): JsonResponse
    {
        $data = $request->validate([
            'court_case_id' => ['nullable', 'exists:court_cases,id'],
            'case_number' => ['nullable', 'string', 'max:100'],
            'cnr_number' => ['nullable', 'string', 'max:100'],
            'advocate_id' => ['nullable', 'exists:users,id'],
            'serial_number' => ['nullable', 'integer', 'min:1'],
            'item_number' => ['nullable', 'string', 'max:50'],
            'remarks' => ['nullable', 'string'],
        ]);

        $causeListEntry->update($data);
        if (! $causeListEntry->court_case_id) {
            $this->attemptMatch($causeListEntry);
        }

        return response()->json(['data' => CauseListEntryResource::make($causeListEntry->fresh('courtCase'))]);
    }

    public function destroy(CauseListEntry $causeListEntry): JsonResponse
    {
        $causeListEntry->delete();

        return response()->json(['meta' => ['deleted' => true]]);
    }

    public function match(CauseListEntry $causeListEntry): JsonResponse
    {
        $this->attemptMatch($causeListEntry, force: true);

        return response()->json(['data' => CauseListEntryResource::make($causeListEntry->fresh('courtCase'))]);
    }

    protected function attemptMatch(CauseListEntry $entry, bool $force = false): void
    {
        if ($entry->court_case_id && ! $force) {
            return;
        }

        $case = null;
        if ($entry->cnr_number) {
            $case = CourtCase::query()->where('cnr_number', $entry->cnr_number)->first();
        }
        if (! $case && $entry->case_number) {
            $case = CourtCase::query()->where('case_number', $entry->case_number)->first();
        }

        if ($case) {
            $entry->update([
                'court_case_id' => $case->id,
                'match_status' => 'matched',
                'matched_at' => now(),
            ]);
        } elseif ($force) {
            $entry->update(['match_status' => 'unmatched']);
        }
    }
}