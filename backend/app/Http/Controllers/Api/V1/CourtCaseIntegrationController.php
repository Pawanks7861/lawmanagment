<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\CourtCase;
use App\Models\CourtCaseExternalLink;
use App\Models\CourtSyncProposal;
use App\Models\ExternalSyncRun;
use App\Models\IntegrationConnection;
use App\Models\Matter;
use App\Services\CourtCaseLinkService;
use App\Services\CourtCaseSyncService;
use App\Services\CourtProviders\Exceptions\ProviderConfigurationException;
use App\Services\CourtProviders\Exceptions\ProviderTransportException;
use App\Services\CourtProviders\Exceptions\UnsupportedProviderOperationException;
use App\Services\CourtSyncProposalApplier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CourtCaseIntegrationController extends Controller
{
    public function __construct(
        private readonly CourtCaseLinkService $links,
        private readonly CourtCaseSyncService $sync,
        private readonly CourtSyncProposalApplier $applier,
    ) {}

    public function links(CourtCase $courtCase): JsonResponse
    {
        $this->authorizeCase($courtCase);

        return response()->json([
            'data' => $courtCase->externalLinks()->with('connection')->get()->map(fn ($l) => $this->serializeLink($l)),
        ]);
    }

    public function search(Request $request, CourtCase $courtCase): JsonResponse
    {
        $this->authorizeCase($courtCase, update: true);

        $data = $request->validate([
            'integration_connection_id' => ['required', 'integer', 'exists:integration_connections,id'],
            'cnr_number' => ['nullable', 'string', 'max:64'],
            'case_number' => ['nullable', 'string', 'max:120'],
            'case_year' => ['nullable', 'integer'],
            'case_type' => ['nullable', 'string', 'max:80'],
            'state' => ['nullable', 'string', 'max:80'],
            'district' => ['nullable', 'string', 'max:80'],
            'force_ambiguous' => ['sometimes', 'boolean'],
        ]);

        $connection = IntegrationConnection::query()->findOrFail($data['integration_connection_id']);
        abort_unless((int) $connection->chamber_id === (int) $courtCase->chamber_id, 404);

        $result = $this->links->search($courtCase, $connection, $data);

        return response()->json([
            'data' => $result['matches'],
            'meta' => [
                'requires_confirmation' => $result['requires_confirmation'],
                'is_live_court' => false,
                'note' => 'Matches are provider suggestions only — not automatic links.',
            ],
        ]);
    }

    public function link(Request $request, CourtCase $courtCase): JsonResponse
    {
        $this->authorizeCase($courtCase, update: true);

        $data = $request->validate([
            'integration_connection_id' => ['required', 'integer', 'exists:integration_connections,id'],
            'external_id' => ['required', 'string', 'max:160'],
            'external_case_number' => ['nullable', 'string', 'max:120'],
            'case_number' => ['nullable', 'string', 'max:120'],
            'cnr_number' => ['nullable', 'string', 'max:64'],
            'court_name' => ['nullable', 'string', 'max:255'],
            'state' => ['nullable', 'string', 'max:80'],
            'district' => ['nullable', 'string', 'max:80'],
            'case_type' => ['nullable', 'string', 'max:80'],
            'case_year' => ['nullable', 'integer'],
            'match_confidence' => ['nullable', 'string', 'max:40'],
            'match_rationale' => ['nullable', 'string', 'max:255'],
            'is_test_data' => ['sometimes', 'boolean'],
            'confirmed' => ['sometimes', 'boolean'],
        ]);

        $connection = IntegrationConnection::query()->findOrFail($data['integration_connection_id']);
        $link = $this->links->link($courtCase, $connection, $data, (int) $request->user()->id);

        return response()->json(['data' => $this->serializeLink($link->load('connection'))], 201);
    }

    public function unlink(Request $request, CourtCase $courtCase, CourtCaseExternalLink $link): JsonResponse
    {
        $this->authorizeCase($courtCase, update: true);
        abort_unless((int) $link->court_case_id === (int) $courtCase->id, 404);

        $this->links->unlink($link, (int) $request->user()->id, $request->input('reason'));

        return response()->json(['meta' => ['unlinked' => true]]);
    }

    public function sync(Request $request, CourtCase $courtCase): JsonResponse
    {
        $this->authorizeCase($courtCase, update: true);

        $data = $request->validate([
            'court_case_external_link_id' => ['nullable', 'integer'],
            'integration_connection_id' => ['nullable', 'integer'],
        ]);

        $linkQuery = $courtCase->externalLinks();
        if (! empty($data['court_case_external_link_id'])) {
            $linkQuery->where('id', $data['court_case_external_link_id']);
        } elseif (! empty($data['integration_connection_id'])) {
            $linkQuery->where('integration_connection_id', $data['integration_connection_id']);
        }
        $link = $linkQuery->first();
        if (! $link) {
            return response()->json(['message' => 'No external court-data link found for this case.'], 422);
        }

        try {
            $result = $this->sync->sync($courtCase, $link, (int) $request->user()->id, 'manual');
        } catch (UnsupportedProviderOperationException|ProviderConfigurationException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (ProviderTransportException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'meta' => ['classification' => $e->classification],
            ], 502);
        }

        return response()->json([
            'data' => [
                'run' => $result['run'],
                'proposals' => $result['proposals'],
                'payload' => $result['payload'],
            ],
            'meta' => [
                'applied' => false,
                'note' => 'Proposed changes require review. Nothing was overwritten automatically.',
            ],
        ]);
    }

    public function proposals(Request $request, CourtCase $courtCase): JsonResponse
    {
        $this->authorizeCase($courtCase);

        $status = $request->query('status');
        $rows = CourtSyncProposal::query()
            ->where('court_case_id', $courtCase->id)
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        return response()->json(['data' => $rows]);
    }

    public function acceptProposal(Request $request, CourtCase $courtCase, CourtSyncProposal $proposal): JsonResponse
    {
        $this->authorizeCase($courtCase, update: true);
        abort_unless((int) $proposal->court_case_id === (int) $courtCase->id, 404);

        $data = $request->validate(['verification_note' => ['nullable', 'string', 'max:1000']]);
        $updated = $this->applier->accept($proposal, (int) $request->user()->id, $data['verification_note'] ?? null);

        return response()->json(['data' => $updated]);
    }

    public function rejectProposal(Request $request, CourtCase $courtCase, CourtSyncProposal $proposal): JsonResponse
    {
        $this->authorizeCase($courtCase, update: true);
        abort_unless((int) $proposal->court_case_id === (int) $courtCase->id, 404);

        $data = $request->validate(['verification_note' => ['nullable', 'string', 'max:1000']]);
        $updated = $this->applier->reject($proposal, (int) $request->user()->id, $data['verification_note'] ?? null);

        return response()->json(['data' => $updated]);
    }

    public function syncRuns(CourtCase $courtCase): JsonResponse
    {
        $this->authorizeCase($courtCase);

        $runs = ExternalSyncRun::query()
            ->where('court_case_id', $courtCase->id)
            ->orderByDesc('id')
            ->limit(50)
            ->get();

        return response()->json(['data' => $runs]);
    }

    private function authorizeCase(CourtCase $courtCase, bool $update = false): void
    {
        if ($courtCase->matter) {
            $this->authorize($update ? 'update' : 'view', $courtCase->matter);
        } else {
            $this->authorize($update ? 'create' : 'viewAny', Matter::class);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeLink(CourtCaseExternalLink $link): array
    {
        return [
            'id' => $link->id,
            'court_case_id' => $link->court_case_id,
            'integration_connection_id' => $link->integration_connection_id,
            'provider' => $link->connection?->provider,
            'provider_name' => $link->connection?->name,
            'external_id' => $link->external_id,
            'external_case_number' => $link->external_case_number,
            'cnr_number' => $link->cnr_number,
            'court_name' => $link->court_name,
            'match_confidence' => $link->match_confidence,
            'link_metadata' => $link->link_metadata,
            'last_synced_at' => $link->last_synced_at?->toIso8601String(),
            'source_updated_at' => $link->source_updated_at?->toIso8601String(),
            'is_test_data' => (bool) data_get($link->link_metadata, 'is_test_data'),
        ];
    }
}
