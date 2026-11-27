<?php

namespace App\Http\Controllers\Api\V1\AI;

use App\AI\Services\AIProviderManager;
use App\Http\Controllers\Controller;
use App\Models\AiSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AiSettingsController extends Controller
{
    public function __construct(private readonly AIProviderManager $managers) {}

    public function show(Request $request): JsonResponse
    {
        abort_unless($this->managers->userMayManageAi($request->user()) || $this->managers->userMayUseAi($request->user()), 403);
        $settings = $this->managers->settingsForChamber((int) (app('current_chamber_id') ?? $request->user()->current_chamber_id));

        return response()->json(['data' => $this->publicSettings($settings)]);
    }

    public function update(Request $request): JsonResponse
    {
        abort_unless($this->managers->userMayManageAi($request->user()), 403);

        $data = $request->validate([
            'enabled' => ['sometimes', 'boolean'],
            'provider' => ['sometimes', 'in:disabled,mock,openai_compatible'],
            'model' => ['nullable', 'string', 'max:120'],
            'api_key' => ['nullable', 'string', 'max:500'],
            'base_url' => ['nullable', 'url', 'max:255'],
            'features' => ['nullable', 'array'],
            'monthly_request_limit' => ['nullable', 'integer', 'min:1'],
            'per_user_monthly_limit' => ['nullable', 'integer', 'min:1'],
            'max_input_chars' => ['nullable', 'integer', 'min:1000'],
            'max_output_chars' => ['nullable', 'integer', 'min:500'],
            'data_processing_acknowledged' => ['sometimes', 'boolean'],
        ]);

        if (
            ($data['provider'] ?? null) === 'mock'
            && app()->environment('production')
            && ! (bool) env('AI_ALLOW_MOCK_IN_PRODUCTION', false)
        ) {
            abort(422, 'Mock AI provider is disabled in production. Use openai_compatible or disabled.');
        }

        $settings = $this->managers->settingsForChamber((int) app('current_chamber_id'));
        $credentials = $settings->credentials ?? [];
        if (array_key_exists('api_key', $data) && $data['api_key']) {
            $credentials['api_key'] = $data['api_key'];
        }
        if (array_key_exists('base_url', $data) && $data['base_url']) {
            $credentials['base_url'] = $data['base_url'];
        }

        $settings->fill([
            'enabled' => $data['enabled'] ?? $settings->enabled,
            'provider' => $data['provider'] ?? $settings->provider,
            'model' => $data['model'] ?? $settings->model,
            'credentials' => $credentials,
            'features' => $data['features'] ?? $settings->features,
            'monthly_request_limit' => $data['monthly_request_limit'] ?? $settings->monthly_request_limit,
            'per_user_monthly_limit' => $data['per_user_monthly_limit'] ?? $settings->per_user_monthly_limit,
            'max_input_chars' => $data['max_input_chars'] ?? $settings->max_input_chars,
            'max_output_chars' => $data['max_output_chars'] ?? $settings->max_output_chars,
            'updated_by' => $request->user()->id,
        ]);

        if (! empty($data['data_processing_acknowledged'])) {
            $settings->data_processing_acknowledged = true;
            $settings->data_processing_acknowledged_at = now();
        }

        $settings->save();

        return response()->json(['data' => $this->publicSettings($settings->fresh())]);
    }

    public function test(Request $request): JsonResponse
    {
        abort_unless($this->managers->userMayManageAi($request->user()), 403);
        $settings = $this->managers->settingsForChamber((int) app('current_chamber_id'));
        $result = $this->managers->resolve($settings)->testConnection();

        return response()->json([
            'data' => [
                'connected' => $result->connected,
                'message' => $result->message,
                'provider' => $result->provider,
                'model' => $result->model,
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function publicSettings(AiSetting $settings): array
    {
        return [
            'enabled' => $settings->enabled,
            'provider' => $settings->provider,
            'model' => $settings->model,
            'features' => $settings->features,
            'monthly_request_limit' => $settings->monthly_request_limit,
            'per_user_monthly_limit' => $settings->per_user_monthly_limit,
            'max_input_chars' => $settings->max_input_chars,
            'max_output_chars' => $settings->max_output_chars,
            'data_processing_acknowledged' => $settings->data_processing_acknowledged,
            'has_api_key' => filled(data_get($settings->credentials, 'api_key')),
            'base_url' => data_get($settings->credentials, 'base_url'),
            'credentials_exposed' => false,
        ];
    }
}
