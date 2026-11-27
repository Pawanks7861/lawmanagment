<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\HearingResource;
use App\Services\MyLegalDayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MyLegalDayController extends Controller
{
    public function __invoke(Request $request, MyLegalDayService $service): JsonResponse
    {
        $filters = $request->validate([
            'range' => ['nullable', 'in:today,tomorrow,week,custom'],
            'date' => ['nullable', 'date'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'advocate_id' => ['nullable', 'integer'],
            'court_id' => ['nullable', 'integer'],
            'matter_id' => ['nullable', 'integer'],
            'preparation_status' => ['nullable', 'string', 'max:40'],
            'team_view' => ['nullable', 'boolean'],
        ]);

        if (! empty($filters['team_view']) && ! $request->user()?->can('hearings.view')) {
            abort(403);
        }

        $payload = $service->build($request->user(), $filters);

        $payload['todays_schedule'] = HearingResource::collection($payload['todays_schedule'])->resolve();
        $payload['tomorrow_preparation'] = HearingResource::collection($payload['tomorrow_preparation'])->resolve();

        return response()->json(['data' => $payload]);
    }
}
