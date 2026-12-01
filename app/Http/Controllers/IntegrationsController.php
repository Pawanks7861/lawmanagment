<?php

namespace App\Http\Controllers;

use App\Models\IntegrationConnection;
use App\Services\CourtProviders\CourtDataProviderRegistry;
use App\Services\IntegrationConnectionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class IntegrationsController extends Controller
{
    public function __construct(
        private readonly IntegrationConnectionService $service,
        private readonly CourtDataProviderRegistry $registry,
    ) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', IntegrationConnection::class);

        $chamberId = (int) app('current_chamber_id');

        $integrations = IntegrationConnection::forChamber($chamberId)
            ->orderBy('name')
            ->get()
            ->map(fn (IntegrationConnection $c) => $this->serialize($c));

        return Inertia::render('Settings/Integrations', [
            'catalog' => $this->registry->catalog(),
            'integrations' => $integrations,
            'canManage' => $request->user()?->can('integrations.manage')
                || $request->user()?->can('settings.manage'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('manage', IntegrationConnection::class);

        $data = $request->validate([
            'provider' => ['required', 'string', 'max:60'],
            'name' => ['nullable', 'string', 'max:255'],
        ]);

        if (! $this->registry->has($data['provider'])) {
            throw ValidationException::withMessages([
                'provider' => 'Unknown integration provider.',
            ]);
        }

        $label = $this->registry->get($data['provider'])->label();
        $chamberId = (int) app('current_chamber_id');

        $this->service->create(
            $chamberId,
            [
                'provider' => $data['provider'],
                'name' => filled($data['name'] ?? null) ? $data['name'] : $label,
            ],
            (int) $request->user()->id
        );

        return back()->with('success', 'Provider connection created.');
    }

    public function test(Request $request, IntegrationConnection $integration): RedirectResponse
    {
        $this->authorize('manage', $integration);
        $this->assertChamber($integration);

        $connection = $this->service->test($integration, (int) $request->user()->id);

        if ($connection->statusEnum()->value === 'connected') {
            return back()->with('success', $connection->last_error ?: 'Connection test succeeded.');
        }

        return back()->with('error', $connection->last_error ?: 'Connection test failed.');
    }

    public function enable(Request $request, IntegrationConnection $integration): RedirectResponse
    {
        $this->authorize('manage', $integration);
        $this->assertChamber($integration);

        $this->service->enable($integration, (int) $request->user()->id);

        return back()->with('success', 'Integration enabled.');
    }

    public function disable(Request $request, IntegrationConnection $integration): RedirectResponse
    {
        $this->authorize('manage', $integration);
        $this->assertChamber($integration);

        $this->service->disable($integration, (int) $request->user()->id);

        return back()->with('success', 'Integration disabled.');
    }

    private function assertChamber(IntegrationConnection $integration): void
    {
        abort_unless(
            (int) $integration->chamber_id === (int) app('current_chamber_id'),
            404
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function serialize(IntegrationConnection $c): array
    {
        $caps = $this->registry->has($c->provider)
            ? $this->registry->get($c->provider)->getProviderCapabilities()
            : [];

        return [
            'id' => $c->id,
            'provider' => $c->provider,
            'provider_type' => $c->provider_type,
            'name' => $c->name,
            'status' => $c->statusEnum()->value,
            'last_tested_at' => $c->last_tested_at?->toIso8601String(),
            'last_synced_at' => $c->last_synced_at?->toIso8601String(),
            'last_error' => $c->last_error,
            'is_live_court' => (bool) ($caps['is_live_court'] ?? false),
            'is_test_data' => (bool) ($caps['is_test_data'] ?? false),
        ];
    }
}
