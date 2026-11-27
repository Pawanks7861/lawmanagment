<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\CourtDiaryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CourtDiaryController extends Controller
{
    public function __construct(private readonly CourtDiaryService $diary) {}

    public function __invoke(Request $request): JsonResponse
    {
        abort_unless($request->user()?->can('hearings.view'), 403);

        $paginator = $this->diary->daily((int) app('current_chamber_id'), [
            'date' => $request->query('date'),
            'court_id' => $request->integer('court_id') ?: null,
            'advocate_id' => $request->integer('advocate_id') ?: null,
            'per_page' => min(100, max(5, $request->integer('per_page') ?: 50)),
        ]);

        return response()->json([
            'data' => $paginator->items(),
            'meta' => [
                'date' => $request->query('date') ?: now(config('app.timezone'))->toDateString(),
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
                'note' => 'Item numbers and times shown only when recorded. Unverified court updates are never auto-confirmed.',
            ],
        ]);
    }
}
