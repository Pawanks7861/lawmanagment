<?php

namespace App\AI\Services;

use App\AI\Contracts\AIProviderInterface;
use App\AI\Providers\DisabledAIProvider;
use App\AI\Providers\MockAIProvider;
use App\AI\Providers\OpenAICompatibleProvider;
use App\Models\AiSetting;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class AIProviderManager
{
    public function settingsForChamber(int $chamberId): AiSetting
    {
        return AiSetting::query()->firstOrCreate(
            ['chamber_id' => $chamberId],
            [
                'enabled' => false,
                'provider' => 'disabled',
                'features' => [
                    'assistant' => true,
                    'court_order_summary' => true,
                    'document_analysis' => true,
                    'drafting' => true,
                    'research' => true,
                    'hearing_prep' => true,
                ],
                'max_input_chars' => 60000,
                'max_output_chars' => 12000,
            ]
        );
    }

    public function resolve(?AiSetting $settings = null): AIProviderInterface
    {
        $settings ??= $this->settingsForChamber((int) (app('current_chamber_id') ?? 0));

        if (! $settings->enabled || $settings->provider === 'disabled') {
            return new DisabledAIProvider;
        }

        if ($settings->provider === 'mock' && app()->environment('production') && ! (bool) env('AI_ALLOW_MOCK_IN_PRODUCTION', false)) {
            return new DisabledAIProvider;
        }

        return match ($settings->provider) {
            'mock' => new MockAIProvider,
            'openai_compatible' => new OpenAICompatibleProvider(
                apiKey: (string) data_get($settings->credentials, 'api_key', ''),
                model: $settings->model ?: 'gpt-4o-mini',
                baseUrl: (string) data_get($settings->credentials, 'base_url', 'https://api.openai.com/v1'),
            ),
            default => new DisabledAIProvider,
        };
    }

    public function assertFeature(AiSetting $settings, string $feature): void
    {
        if (! $settings->enabled || $settings->provider === 'disabled') {
            throw ValidationException::withMessages([
                'ai' => 'AI is disabled for this chamber. Configure Settings → AI Configuration.',
            ]);
        }

        if (! $settings->featureEnabled($feature)) {
            throw ValidationException::withMessages([
                'ai' => "AI feature [{$feature}] is not enabled for this chamber.",
            ]);
        }

        if ($settings->provider === 'openai_compatible' && ! $settings->data_processing_acknowledged) {
            throw ValidationException::withMessages([
                'ai' => 'Acknowledge data-processing terms before using an external AI provider.',
            ]);
        }
    }

    public function userMayUseAi(User $user): bool
    {
        if ($user->hasRole('client')) {
            return false;
        }

        return $user->can('ai.use') || $user->can('settings.manage') || $user->hasRole(['chamber_owner', 'advocate', 'junior_advocate']);
    }

    public function userMayManageAi(User $user): bool
    {
        return $user->can('ai.manage') || $user->can('settings.manage') || $user->hasRole('chamber_owner');
    }
}
