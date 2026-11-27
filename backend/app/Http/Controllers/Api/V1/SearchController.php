<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\CourtCase;
use App\Models\Document;
use App\Models\Hearing;
use App\Models\Matter;
use App\Models\Party;
use App\Models\Task;
use App\Support\MatterAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class SearchController extends Controller
{
    private const PER_CATEGORY_LIMIT = 10;

    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:1', 'max:100'],
        ]);

        $query = trim($validated['q']);
        $user = $request->user();
        $chamberId = (int) app('current_chamber_id');
        $term = '%'.$query.'%';

        $empty = [
            'clients' => [],
            'matters' => [],
            'court_cases' => [],
            'parties' => [],
            'hearings' => [],
            'documents' => [],
            'tasks' => [],
        ];

        if ($query === '') {
            return response()->json([
                'data' => $empty,
                'meta' => ['query' => $query],
            ]);
        }

        $data = $empty;

        if ($user->can('clients.view')) {
            $data['clients'] = Client::forChamber($chamberId)
                ->where(function ($inner) use ($term): void {
                    $inner->where('name', 'like', $term)
                        ->orWhere('client_number', 'like', $term)
                        ->orWhere('mobile', 'like', $term)
                        ->orWhere('email', 'like', $term);
                })
                ->limit(self::PER_CATEGORY_LIMIT)
                ->get(['id', 'name', 'client_number', 'mobile', 'email'])
                ->map(fn (Client $client) => [
                    'id' => $client->id,
                    'name' => $client->name,
                    'client_number' => $client->client_number,
                    'mobile' => $client->mobile,
                    'email' => $client->email,
                ])
                ->all();
        }

        if ($user->can('matters.view')) {
            $data['matters'] = MatterAccess::applyViewableMattersScope(
                Matter::forChamber($chamberId)->where(function ($inner) use ($term): void {
                    $inner->where('title', 'like', $term)
                        ->orWhere('matter_number', 'like', $term);
                }),
                $user
            )
                ->limit(self::PER_CATEGORY_LIMIT)
                ->get(['id', 'title', 'matter_number'])
                ->map(fn (Matter $matter) => [
                    'id' => $matter->id,
                    'title' => $matter->title,
                    'matter_number' => $matter->matter_number,
                ])
                ->all();
        }

        if ($user->can('matters.view')) {
            $courtCases = CourtCase::forChamber($chamberId)
                ->where(function ($inner) use ($term): void {
                    $inner->where('title', 'like', $term)
                        ->orWhere('case_number', 'like', $term)
                        ->orWhere('cnr_number', 'like', $term);
                })
                ->with('matter:id,confidentiality,assigned_advocate_id')
                ->limit(self::PER_CATEGORY_LIMIT * 2)
                ->get(['id', 'title', 'case_number', 'cnr_number', 'matter_id']);

            $data['court_cases'] = $courtCases
                ->filter(function (CourtCase $case) use ($user): bool {
                    if (! $case->matter_id || ! $case->matter) {
                        return true;
                    }

                    return MatterAccess::canViewMatter($user, $case->matter);
                })
                ->take(self::PER_CATEGORY_LIMIT)
                ->map(fn (CourtCase $case) => [
                    'id' => $case->id,
                    'title' => $case->title,
                    'case_number' => $case->case_number,
                    'cnr_number' => $case->cnr_number,
                    'matter_id' => $case->matter_id,
                ])
                ->values()
                ->all();
        }

        $data['parties'] = Party::forChamber($chamberId)
            ->where('name', 'like', $term)
            ->limit(self::PER_CATEGORY_LIMIT)
            ->get(['id', 'name'])
            ->map(fn (Party $party) => [
                'id' => $party->id,
                'name' => $party->name,
            ])
            ->all();

        if ($user->can('hearings.view')) {
            $hearings = Hearing::forChamber($chamberId)
                ->whereHas('matter', function ($matterQuery) use ($term, $user): void {
                    MatterAccess::applyViewableMattersScope($matterQuery, $user)
                        ->where('title', 'like', $term);
                })
                ->with('matter:id,title,matter_number')
                ->limit(self::PER_CATEGORY_LIMIT)
                ->get(['id', 'matter_id', 'scheduled_at', 'hearing_type', 'status']);

            $data['hearings'] = $hearings
                ->filter(fn (Hearing $hearing) => Gate::forUser($user)->allows('view', $hearing))
                ->map(fn (Hearing $hearing) => [
                    'id' => $hearing->id,
                    'matter_id' => $hearing->matter_id,
                    'matter_title' => $hearing->matter?->title,
                    'matter_number' => $hearing->matter?->matter_number,
                    'scheduled_at' => $hearing->scheduled_at?->toIso8601String(),
                    'hearing_type' => $hearing->hearing_type,
                    'status' => $hearing->status,
                ])
                ->all();
        }

        if ($user->can('documents.view')) {
            $documents = Document::forChamber($chamberId)
                ->where('title', 'like', $term)
                ->limit(self::PER_CATEGORY_LIMIT * 3)
                ->get();

            $data['documents'] = $documents
                ->filter(fn (Document $document) => Gate::forUser($user)->allows('view', $document))
                ->take(self::PER_CATEGORY_LIMIT)
                ->map(fn (Document $document) => [
                    'id' => $document->id,
                    'title' => $document->title,
                    'matter_id' => $document->matter_id,
                ])
                ->values()
                ->all();
        }

        if ($user->can('tasks.view')) {
            $tasks = Task::forChamber($chamberId)
                ->where('title', 'like', $term)
                ->with('matter:id,confidentiality,assigned_advocate_id')
                ->limit(self::PER_CATEGORY_LIMIT * 2)
                ->get(['id', 'title', 'matter_id', 'assigned_to', 'created_by']);

            $data['tasks'] = $tasks
                ->filter(fn (Task $task) => Gate::forUser($user)->allows('view', $task))
                ->take(self::PER_CATEGORY_LIMIT)
                ->map(fn (Task $task) => [
                    'id' => $task->id,
                    'title' => $task->title,
                    'matter_id' => $task->matter_id,
                ])
                ->values()
                ->all();
        }

        return response()->json([
            'data' => $data,
            'meta' => ['query' => $query],
        ]);
    }
}