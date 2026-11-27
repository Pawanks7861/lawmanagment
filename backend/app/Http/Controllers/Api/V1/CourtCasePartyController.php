<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CourtCasePartyResource;
use App\Models\CourtCase;
use App\Models\CourtCaseParty;
use App\Models\Matter;
use App\Models\Party;
use App\Rules\SafeEmail;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CourtCasePartyController extends Controller
{
    public function index(CourtCase $courtCase): AnonymousResourceCollection
    {
        $this->authorizeCourtCase($courtCase);

        return CourtCasePartyResource::collection(
            $courtCase->parties()->with('party')->orderBy('id')->get()
        );
    }

    public function store(Request $request, CourtCase $courtCase): JsonResponse
    {
        $this->authorizeCourtCase($courtCase, update: true);

        $data = $request->validate([
            'party_id' => ['nullable', 'integer', 'exists:parties,id'],
            'party_name' => ['nullable', 'string', 'max:255'],
            'side' => ['nullable', 'string', 'max:100'],
            'party_type' => ['nullable', 'string', 'max:100'],
            'advocate_name' => ['nullable', 'string', 'max:255'],
            'mobile' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'string', 'max:255', new SafeEmail],
            'notes' => ['nullable', 'string'],
        ]);

        if (empty($data['party_id']) && empty($data['party_name'])) {
            return response()->json(['message' => 'Provide party_id or party_name.'], 422);
        }

        $partyId = $data['party_id'] ?? null;
        if (! $partyId && ! empty($data['party_name'])) {
            $party = Party::create([
                'chamber_id' => $courtCase->chamber_id,
                'name' => $data['party_name'],
                'party_type' => $data['party_type'] ?? null,
                'mobile' => $data['mobile'] ?? null,
                'email' => $data['email'] ?? null,
            ]);
            $partyId = $party->id;
        }

        $row = CourtCaseParty::create([
            'chamber_id' => $courtCase->chamber_id,
            'court_case_id' => $courtCase->id,
            'party_id' => $partyId,
            'party_name' => $data['party_name'] ?? null,
            'side' => $data['side'] ?? null,
            'advocate_name' => $data['advocate_name'] ?? null,
            'notes' => $data['notes'] ?? null,
        ]);

        return response()->json([
            'data' => CourtCasePartyResource::make($row->load('party')),
        ], 201);
    }

    public function update(Request $request, CourtCase $courtCase, CourtCaseParty $party): JsonResponse
    {
        $this->authorizeCourtCase($courtCase, update: true);
        abort_unless($party->court_case_id === $courtCase->id, 404);

        $data = $request->validate([
            'party_name' => ['nullable', 'string', 'max:255'],
            'side' => ['nullable', 'string', 'max:100'],
            'advocate_name' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'party_id' => ['nullable', 'integer', 'exists:parties,id'],
        ]);

        $party->update($data);

        return response()->json([
            'data' => CourtCasePartyResource::make($party->fresh('party')),
        ]);
    }

    public function destroy(CourtCase $courtCase, CourtCaseParty $party): JsonResponse
    {
        $this->authorizeCourtCase($courtCase, update: true);
        abort_unless($party->court_case_id === $courtCase->id, 404);
        $party->delete();

        return response()->json(['meta' => ['deleted' => true]]);
    }

    private function authorizeCourtCase(CourtCase $courtCase, bool $update = false): void
    {
        if ($courtCase->matter) {
            $this->authorize($update ? 'update' : 'view', $courtCase->matter);
        } else {
            $this->authorize($update ? 'create' : 'viewAny', Matter::class);
        }
    }
}
