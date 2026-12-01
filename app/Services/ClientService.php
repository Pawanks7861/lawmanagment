<?php

namespace App\Services;

use App\Models\Client;
use Illuminate\Support\Collection;

class ClientService
{
    public function generateClientNumber(int $chamberId): string
    {
        $year = now()->format('Y');
        $prefix = "CL-{$year}-";

        $last = Client::withoutGlobalScopes()
            ->where('chamber_id', $chamberId)
            ->where('client_number', 'like', $prefix.'%')
            ->orderByDesc('id')
            ->value('client_number');

        $sequence = 1;
        if ($last && preg_match('/-(\d+)$/', $last, $matches)) {
            $sequence = (int) $matches[1] + 1;
        }

        return $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }

    /**
     * @return array{possible_matches: Collection<int, array<string, mixed>>, requires_review: bool}
     */
    public function findPossibleDuplicates(int $chamberId, array $attributes, ?int $excludeClientId = null): array
    {
        $matches = collect();
        $name = trim((string) ($attributes['name'] ?? ''));
        $mobile = $this->normalizePhone((string) ($attributes['mobile'] ?? ''));
        $email = strtolower(trim((string) ($attributes['email'] ?? '')));

        $query = Client::withoutGlobalScopes()
            ->where('chamber_id', $chamberId);

        if ($excludeClientId) {
            $query->where('id', '!=', $excludeClientId);
        }

        $candidates = $query->get();

        foreach ($candidates as $client) {
            $reasons = [];
            if ($name !== '' && $this->namesSimilar($name, $client->name)) {
                $reasons[] = 'name_similarity';
            }
            if ($mobile !== '' && $this->normalizePhone((string) $client->mobile) === $mobile) {
                $reasons[] = 'mobile_match';
            }
            if ($email !== '' && strtolower((string) $client->email) === $email) {
                $reasons[] = 'email_match';
            }

            if ($reasons !== []) {
                $matches->push([
                    'client_id' => $client->id,
                    'client_number' => $client->client_number,
                    'name' => $client->name,
                    'mobile' => $client->mobile,
                    'email' => $client->email,
                    'match_reasons' => $reasons,
                ]);
            }
        }

        return [
            'possible_matches' => $matches,
            'requires_review' => $matches->isNotEmpty(),
        ];
    }

    public function create(int $chamberId, array $data, int $createdBy): Client
    {
        $data['chamber_id'] = $chamberId;
        $data['client_number'] = $data['client_number'] ?? $this->generateClientNumber($chamberId);
        $data['created_by'] = $createdBy;

        return Client::create($data);
    }

    public function update(Client $client, array $data): Client
    {
        $client->update($data);

        return $client->fresh();
    }

    protected function normalizePhone(string $phone): string
    {
        return preg_replace('/\D+/', '', $phone) ?? '';
    }

    protected function namesSimilar(string $a, string $b): bool
    {
        $a = strtolower(trim($a));
        $b = strtolower(trim($b));

        if ($a === $b) {
            return true;
        }

        similar_text($a, $b, $percent);

        return $percent >= 85;
    }
}