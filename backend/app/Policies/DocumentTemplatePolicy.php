<?php

namespace App\Policies;

use App\Models\DocumentTemplate;
use App\Models\User;

class DocumentTemplatePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('documents.view');
    }

    public function view(User $user, DocumentTemplate $documentTemplate): bool
    {
        return $user->can('documents.view') && $this->sameChamber($user, $documentTemplate);
    }

    public function create(User $user): bool
    {
        return $user->can('documents.create');
    }

    public function update(User $user, DocumentTemplate $documentTemplate): bool
    {
        return $user->can('documents.update') && $this->sameChamber($user, $documentTemplate);
    }

    public function delete(User $user, DocumentTemplate $documentTemplate): bool
    {
        return $user->can('documents.delete') && $this->sameChamber($user, $documentTemplate);
    }

    protected function sameChamber(User $user, DocumentTemplate $documentTemplate): bool
    {
        return $user->is_platform_admin || $user->belongsToChamber($documentTemplate->chamber_id);
    }
}