<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Party;
use Illuminate\Support\Collection;

class ConflictCheckService
{
    public const DISCLAIMER = 'Possible matches are indicative only. The absence of a match does NOT constitute clearance of any legal conflict of interest.';

    /**
     * @return array{disclaimer: string, possible_matches: Collection<int, array<string, mixed>>}
     */
    public function search(int $chamberId, string $query): array
    {
        $term = trim($query);
        $matches = collect();

        if ($term === '') {
            return [
                'disclaimer' => self::DISCLAIMER,
                'possible_matches' => $matches,
            ];
        }

        $like = '%'.$term.'%';

        Client::withoutGlobalScopes()
            ->where('chamber_id', $chamberId)
            ->where(function ($q) use ($like) {
                $q->where('name', 'like', $like)
                    ->orWhere('mobile', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('contact_person', 'like', $like);
            })
            ->limit(25)
            ->get()
            ->each(function (Client $client) use ($matches, $term) {
                $matches->push([
                    'entity_type' => 'client',
                    'entity_id' => $client->id,
                    'name' => $client->name,
                    'mobile' => $client->mobile,
                    'email' => $client->email,
                    'client_number' => $client->client_number,
                    'matched_on' => $this->matchedFields($client->name, $client->mobile, $client->email, $client->contact_person, $term),
                ]);
            });

        Party::withoutGlobalScopes()
            ->where('chamber_id', $chamberId)
            ->where(function ($q) use ($like) {
                $q->where('name', 'like', $like)
                    ->orWhere('mobile', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('contact_person', 'like', $like);
            })
            ->limit(25)
            ->get()
            ->each(function (Party $party) use ($matches, $term) {
                $aliases = (array) data_get($party->metadata, 'aliases', []);
                $aliasHits = collect($aliases)->filter(fn ($alias) => stripos((string) $alias, $term) !== false)->values()->all();

                $fieldHits = $this->matchedFields($party->name, $party->mobile, $party->email, $party->contact_person, $term);
                if ($fieldHits === [] && $aliasHits === []) {
                    return;
                }

                $matches->push([
                    'entity_type' => 'party',
                    'entity_id' => $party->id,
                    'name' => $party->name,
                    'mobile' => $party->mobile,
                    'email' => $party->email,
                    'aliases' => $aliasHits,
                    'matched_on' => array_merge($fieldHits, $aliasHits !== [] ? ['alias'] : []),
                ]);
            });

        return [
            'disclaimer' => self::DISCLAIMER,
            'possible_matches' => $matches->unique(fn ($row) => $row['entity_type'].'-'.$row['entity_id'])->values(),
        ];
    }

    /**
     * @return list<string>
     */
    protected function matchedFields(?string $name, ?string $mobile, ?string $email, ?string $contact, string $term): array
    {
        $hits = [];
        $needle = strtolower($term);

        foreach (['name' => $name, 'mobile' => $mobile, 'email' => $email, 'contact_person' => $contact] as $field => $value) {
            if ($value && stripos($value, $needle) !== false) {
                $hits[] = $field;
            }
        }

        return $hits;
    }
}