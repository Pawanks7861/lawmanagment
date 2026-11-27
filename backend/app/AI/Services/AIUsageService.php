<?php

namespace App\AI\Services;

use App\Models\AiGenerationRequest;
use App\Models\AiSetting;
use App\Models\AiUsageRecord;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class AIUsageService
{
    public function assertWithinQuota(AiSetting $settings, User $user): void
    {
        $monthStart = Carbon::now(config('app.timezone'))->startOfMonth();

        if ($settings->monthly_request_limit) {
            $count = AiUsageRecord::query()
                ->where('chamber_id', $settings->chamber_id)
                ->where('created_at', '>=', $monthStart)
                ->where('success', true)
                ->count();
            if ($count >= $settings->monthly_request_limit) {
                throw ValidationException::withMessages([
                    'ai' => 'Monthly AI request limit reached for this chamber.',
                ]);
            }
        }

        if ($settings->per_user_monthly_limit) {
            $userCount = AiUsageRecord::query()
                ->where('chamber_id', $settings->chamber_id)
                ->where('user_id', $user->id)
                ->where('created_at', '>=', $monthStart)
                ->where('success', true)
                ->count();
            if ($userCount >= $settings->per_user_monthly_limit) {
                throw ValidationException::withMessages([
                    'ai' => 'Your monthly AI request limit has been reached.',
                ]);
            }
        }
    }

    /**
     * @param  array{input_tokens?: int, output_tokens?: int}|null  $usage
     */
    public function record(
        AiSetting $settings,
        User $user,
        string $feature,
        bool $success,
        ?array $usage = null,
        int $requestChars = 0,
        ?AiGenerationRequest $generation = null,
        ?string $errorCode = null,
    ): AiUsageRecord {
        return AiUsageRecord::create([
            'chamber_id' => $settings->chamber_id,
            'user_id' => $user->id,
            'feature' => $feature,
            'provider' => $settings->provider,
            'model' => $settings->model,
            'input_tokens' => (int) ($usage['input_tokens'] ?? 0),
            'output_tokens' => (int) ($usage['output_tokens'] ?? 0),
            'request_chars' => $requestChars,
            'success' => $success,
            'error_code' => $errorCode,
            'generation_request_id' => $generation?->id,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function summary(int $chamberId): array
    {
        $monthStart = Carbon::now(config('app.timezone'))->startOfMonth();
        $rows = AiUsageRecord::query()
            ->where('chamber_id', $chamberId)
            ->where('created_at', '>=', $monthStart)
            ->get();

        return [
            'period_start' => $monthStart->toDateString(),
            'timezone' => config('app.timezone'),
            'total_requests' => $rows->count(),
            'successful_requests' => $rows->where('success', true)->count(),
            'failed_requests' => $rows->where('success', false)->count(),
            'input_tokens' => (int) $rows->sum('input_tokens'),
            'output_tokens' => (int) $rows->sum('output_tokens'),
            'by_feature' => $rows->groupBy('feature')->map->count(),
            'by_user' => $rows->groupBy('user_id')->map->count(),
            'cost_note' => 'Token totals are provider-reported when available. Estimated costs are not billed amounts unless reconciled with provider invoices.',
        ];
    }
}
