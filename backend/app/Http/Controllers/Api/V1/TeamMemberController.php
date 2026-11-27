<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ChamberMember;
use Illuminate\Http\JsonResponse;

class TeamMemberController extends Controller
{
    public function index(): JsonResponse
    {
        $members = ChamberMember::query()
            ->where('chamber_id', app('current_chamber_id'))
            ->with(['user:id,name,email'])
            ->orderByDesc('is_owner')
            ->orderBy('user_id')
            ->get();

        return response()->json([
            'data' => $members->map(fn (ChamberMember $member) => [
                'id' => $member->id,
                'user_id' => $member->user_id,
                'name' => $member->user?->name,
                'email' => $member->user?->email,
                'designation' => $member->designation,
                'is_owner' => (bool) $member->is_owner,
                'status' => $member->status,
                'joined_at' => $member->joined_at?->toIso8601String(),
                'roles' => $member->user?->getRoleNames()->values()->all() ?? [],
            ]),
        ]);
    }
}