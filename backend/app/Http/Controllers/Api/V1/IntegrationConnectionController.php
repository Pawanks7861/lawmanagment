<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ExternalSyncRun;
use App\Models\IntegrationConnection;
use App\Services\CourtProviders\CourtDataProviderRegistry;
use App\Services\IntegrationConnectionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class IntegrationConnectionController extends Controller
{
    public function __construct(
        private readonly IntegrationConnectionService $service,
        private readonly CourtDataProviderRegistry $registry,
    ) {}

    public function catalog(Request $request): JsonResponse
    {
        $this->assertCanManage($request);

        return response()->json(['data' => $this->registry->catalog()]);
    }

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', IntegrationConnection::class);

        $rows = IntegrationConnection::query()
            ->orderBy('name')
            ->get()
            ->map(fn (IntegrationConnection $c) => $this->serialize($c));

        return response()->json(['data' => $rows]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->assertCanManage($request);

        $data = $request->validate([
            'provider' => ['required', 'string', 'max:60'],
            'name' => ['nullable', 'string', 'max:255'],
            'credentials' => ['nullable', 'array'],
            'settings' => ['nullable', 'array'],
            'auto_sync_enabled' => ['sometimes', 'boolean'],
            'sync_interval_minutes' => ['nullable', 'integer', 'min:15', 'max:10080'],
        ]);

        $chamberId = (int) (app('current_chamber_id') ?? $request->user()?->current_chamber_id);
        $connection = $this->service->create($chamberId, $data, (int) $request->user()->id);

        return response()->json(['data' => $this->serialize($connection)], 201);
    }

    public function show(IntegrationConnection $integration): JsonResponse
    {
        $this->authorize('view', $integration);

        return response()->json([
            'data' => $this->serialize($integration, detailed: true),
            'meta' => [
                'capabilities' => $this->registry->get($integration->provider)->getProviderCapabilities(),
            ],
        ]);
    }

    public function update(Request $request, IntegrationConnection $integration): JsonResponse
    {
        $this->authorize('manage', $integration); // @phpstan-ignore-line

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'credentials' => ['sometimes', 'array'],
            'settings' => ['sometimes', 'array'],
            'auto_sync_enabled' => ['sometimes', 'boolean'],
            'sync_interval_minutes' => ['nullable', 'integer', 'min:15', 'max:10080'],
        ]);

        $connection = $this->service->update($integration, $data, (int) $request->user()->id);

        return response()->json(['data' => $this->serialize($connection, detailed: true)]);
    }

    public function test(Request $request, IntegrationConnection $integration): JsonResponse
    {
        $this->authorize('manage', $integration);

        $connection = $this->service->test($integration, (int) $request->user()->id);

        return response()->json([
            'data' => $this->serialize($connection, detailed: true),
            'meta' => [
                'connected' => $connection->statusEnum()->value === 'connected',
                'message' => $connection->last_error ?: 'Test completed.',
            ],
        ]);
    }

    public function enable(Request $request, IntegrationConnection $integration): JsonResponse
    {
        $this->authorize('manage', $integration);
        $connection = $this->service->enable($integration, (int) $request->user()->id);

        return response()->json(['data' => $this->serialize($connection)]);
    }

    public function disable(Request $request, IntegrationConnection $integration): JsonResponse
    {
        $this->authorize('manage', $integration);
        $connection = $this->service->disable($integration, (int) $request->user()->id);

        return response()->json(['data' => $this->serialize($connection)]);
    }

    public function logs(Request $request, IntegrationConnection $integration): JsonResponse
    {
        $this->authorize('view', $integration);

        $runs = ExternalSyncRun::query()
            ->where('integration_connection_id', $integration->id)
            ->orderByDesc('id')
            ->limit($request->integer('limit', 50))
            ->get();

        return response()->json(['data' => $runs]);
    }

    private function assertCanManage(Request $request): void
    {
        $user = $request->user();
        abort_unless(
            $user && ($user->can('integrations.manage') || $user->can('settings.manage')),
            403
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function serialize(IntegrationConnection $c, bool $detailed = false): array
    {
        $caps = $this->registry->has($c->provider)
            ? $this->registry->get($c->provider)->getProviderCapabilities()
            : [];

        $data = [
            'id' => $c->id,
            'provider' => $c->provider,
            'provider_type' => $c->provider_type,
            'name' => $c->name,
            'status' => $c->statusEnum()->value,
            'last_tested_at' => $c->last_tested_at?->toIso8601String(),
            'last_synced_at' => $c->last_synced_at?->toIso8601String(),
            'last_error' => $c->last_error,
            'auto_sync_enabled' => (bool) $c->auto_sync_enabled,
            'sync_interval_minutes' => $c->sync_interval_minutes,
            'capabilities' => $caps['capabilities'] ?? [],
            'is_live_court' => (bool) ($caps['is_live_court'] ?? false),
            'is_test_data' => (bool) ($caps['is_test_data'] ?? false),
            'credentials_configured' => ! empty($c->credentials),
            'settings' => $c->settings ?? [],
        ];

        if ($detailed) {
            $data['supported_courts_hint'] = $caps['notes'] ?? null;
        }

        return $data;
    }
}
