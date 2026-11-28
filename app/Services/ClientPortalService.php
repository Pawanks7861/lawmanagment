<?php

namespace App\Services;

use App\Models\Document;
use App\Models\DocumentShare;
use App\Models\Matter;
use App\Models\PortalMatterAccess;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class ClientPortalService
{
    public function isClientUser(User $user): bool
    {
        return $user->hasRole('client');
    }

    public function hasMatterAccess(User $user, int $matterId): bool
    {
        return PortalMatterAccess::query()
            ->where('user_id', $user->id)
            ->where('matter_id', $matterId)
            ->exists();
    }

    public function mattersQuery(User $user): Builder
    {
        $ids = PortalMatterAccess::query()
            ->where('user_id', $user->id)
            ->pluck('matter_id');

        return Matter::query()->whereIn('id', $ids);
    }

    public function canAccessDocument(User $user, Document $document): bool
    {
        if (! $this->hasMatterAccess($user, (int) $document->matter_id)) {
            return false;
        }

        $share = DocumentShare::query()
            ->where('document_id', $document->id)
            ->where('shared_with_user_id', $user->id)
            ->where(function ($query) {
                $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->exists();

        return $share;
    }

    public function grantMatterAccess(int $chamberId, User $user, int $matterId, ?int $grantedBy = null): PortalMatterAccess
    {
        return PortalMatterAccess::firstOrCreate(
            [
                'user_id' => $user->id,
                'matter_id' => $matterId,
            ],
            [
                'chamber_id' => $chamberId,
                'granted_by' => $grantedBy,
            ]
        );
    }
}