<?php

namespace App\Http\Controllers\Api\V1\Platform;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Chamber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PlatformChamberController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $chambers = Chamber::query()
            ->withCount(['members', 'clients', 'matters'])
            ->orderBy('name')
            ->paginate($request->integer('per_page', 30));

        return response()->json([
            'data' => $chambers->getCollection()->map(fn (Chamber $chamber) => $this->serialize($chamber)),
            'meta' => [
                'current_page' => $chambers->currentPage(),
                'last_page' => $chambers->lastPage(),
                'per_page' => $chambers->perPage(),
                'total' => $chambers->total(),
            ],
        ]);
    }

    public function show(Chamber $chamber): JsonResponse
    {
        $chamber->loadCount(['members', 'clients', 'matters']);

        return response()->json([
            'data' => $this->serialize($chamber),
            'meta' => [
                'scope' => 'platform_registry_only',
                'note' => 'No matter documents, client PII beyond chamber registry, or financial ledgers are exposed.',
            ],
        ]);
    }

    public function updateStatus(Request $request, Chamber $chamber): JsonResponse
    {
        $data = $request->validate([
            'is_active' => ['required', 'boolean'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $before = (bool) $chamber->is_active;
        $chamber->update(['is_active' => $data['is_active']]);

        AuditLog::create([
            'chamber_id' => null,
            'user_id' => $request->user()?->id,
            'event' => 'platform.chamber.status',
            'auditable_type' => Chamber::class,
            'auditable_id' => $chamber->id,
            'old_values' => ['is_active' => $before],
            'new_values' => [
                'is_active' => (bool) $data['is_active'],
                'reason' => $data['reason'] ?? null,
            ],
            'ip_address' => $request->ip(),
        ]);

        return response()->json([
            'data' => $this->serialize($chamber->fresh()->loadCount(['members', 'clients', 'matters'])),
            'meta' => ['audited' => true],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function serialize(Chamber $chamber): array
    {
        return [
            'id' => $chamber->id,
            'name' => $chamber->name,
            'slug' => $chamber->slug,
            'email' => $chamber->email,
            'phone' => $chamber->phone,
            'city' => $chamber->city,
            'state' => $chamber->state,
            'is_active' => $chamber->is_active,
            'members_count' => $chamber->members_count ?? null,
            'clients_count' => $chamber->clients_count ?? null,
            'matters_count' => $chamber->matters_count ?? null,
            'created_at' => $chamber->created_at?->toIso8601String(),
        ];
    }
}