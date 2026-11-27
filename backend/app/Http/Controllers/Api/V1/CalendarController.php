<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Hearing;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CalendarController extends Controller
{
    public function hearings(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Hearing::class);

        $request->validate([
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after_or_equal:from'],
            'advocate_id' => ['nullable', 'exists:users,id'],
            'court_id' => ['nullable', 'exists:courts,id'],
        ]);

        $from = Carbon::parse($request->string('from'))->startOfDay();
        $to = Carbon::parse($request->string('to'))->endOfDay();

        $hearings = Hearing::query()
            ->with(['matter:id,title,matter_number', 'court:id,name'])
            ->whereBetween('scheduled_at', [$from, $to])
            ->when($request->filled('court_id'), fn ($q) => $q->where('court_id', $request->integer('court_id')))
            ->when($request->filled('advocate_id'), function ($q) use ($request) {
                $advocateId = $request->integer('advocate_id');
                $q->where(function ($inner) use ($advocateId) {
                    $inner->where('assigned_advocate_id', $advocateId)
                        ->orWhere('supporting_advocate_id', $advocateId);
                });
            })
            ->orderBy('scheduled_at')
            ->get();

        $events = $hearings->map(fn (Hearing $hearing) => [
            'id' => $hearing->id,
            'title' => trim(($hearing->matter?->matter_number ?? 'Matter').' — '.($hearing->hearing_type ?? 'Hearing')),
            'start' => $hearing->scheduled_at?->toIso8601String(),
            'end' => $hearing->scheduled_at?->copy()->addHour()->toIso8601String(),
            'allDay' => empty($hearing->hearing_time) && $hearing->scheduled_at?->format('H:i') === '09:00',
            'extendedProps' => [
                'hearing_id' => $hearing->id,
                'matter_id' => $hearing->matter_id,
                'court_id' => $hearing->court_id,
                'status' => $hearing->status,
                'bench' => $hearing->bench,
                'courtroom' => $hearing->courtroom,
                'approximate_time' => $hearing->approximate_time,
                'matter_title' => $hearing->matter?->title,
            ],
        ]);

        return response()->json(['data' => $events]);
    }
}