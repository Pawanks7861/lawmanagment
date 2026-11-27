<?php

namespace App\Policies;

use App\Models\Document;
use App\Models\DocumentShare;
use App\Models\MatterAssignment;
use App\Models\User;
use App\Services\DocumentMalwareService;
use App\Support\DocumentScanStatus;

class DocumentPolicy
{
    public function __construct(private readonly DocumentMalwareService $malware) {}

    public function viewAny(User $user): bool
    {
        return $user->can('documents.view');
    }

    public function view(User $user, Document $document): bool
    {
        if (! $user->can('documents.view') || ! $this->sameChamber($user, $document)) {
            return false;
        }

        if ($user->hasRole('client')) {
            return $this->clientShareAccess($user, $document);
        }

        if ($this->staffMatterAccess($user, $document)) {
            return true;
        }

        $scan = (string) ($document->scan_status instanceof \BackedEnum
            ? $document->scan_status->value
            : $document->scan_status);

        return $this->malware->canViewForReview($user, $document)
            && in_array($scan, [
                DocumentScanStatus::INFECTED,
                DocumentScanStatus::PENDING,
                DocumentScanStatus::SCANNING,
                DocumentScanStatus::SCAN_FAILED,
            ], true);
    }

    public function create(User $user): bool
    {
        return $user->can('documents.create');
    }

    public function update(User $user, Document $document): bool
    {
        return $user->can('documents.update')
            && $this->sameChamber($user, $document)
            && $this->staffMatterAccess($user, $document);
    }

    public function delete(User $user, Document $document): bool
    {
        return $user->can('documents.delete')
            && $this->sameChamber($user, $document);
    }

    public function download(User $user, Document $document): bool
    {
        if (! $this->view($user, $document) && ! $this->malware->canViewForReview($user, $document)) {
            return false;
        }

        if (! $this->sameChamber($user, $document) && ! $user->is_platform_admin) {
            return false;
        }

        if ($user->hasRole('client')) {
            if (! $this->clientShareAccess($user, $document)) {
                return false;
            }
        } elseif (! $this->staffMatterAccess($user, $document) && ! $this->malware->canViewForReview($user, $document)) {
            return false;
        }

        return $this->malware->canDownloadBytes($user, $document);
    }

    public function manageQuarantine(User $user, Document $document): bool
    {
        return $this->malware->canManageQuarantine($user)
            && $this->sameChamber($user, $document);
    }

    protected function sameChamber(User $user, Document $document): bool
    {
        return $user->is_platform_admin || $user->belongsToChamber($document->chamber_id);
    }

    protected function staffMatterAccess(User $user, Document $document): bool
    {
        if ($user->is_platform_admin || $user->hasRole(['chamber_owner', 'clerk'])) {
            return true;
        }

        if (! $document->matter_id) {
            return true;
        }

        $matter = $document->matter;
        if ($matter && (int) $matter->assigned_advocate_id === (int) $user->id) {
            return true;
        }

        return MatterAssignment::query()
            ->where('matter_id', $document->matter_id)
            ->where('user_id', $user->id)
            ->exists();
    }

    protected function clientShareAccess(User $user, Document $document): bool
    {
        return DocumentShare::query()
            ->where('document_id', $document->id)
            ->where('shared_with_user_id', $user->id)
            ->where(function ($query) {
                $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->exists();
    }
}