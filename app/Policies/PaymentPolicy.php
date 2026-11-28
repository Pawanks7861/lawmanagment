<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;
use App\Policies\Concerns\ChamberFinanceAccess;

class PaymentPolicy
{
    use ChamberFinanceAccess;

    public function viewAny(User $user): bool
    {
        return $user->can('invoices.view') || $this->isChamberOwner($user);
    }

    public function view(User $user, Payment $payment): bool
    {
        return ($user->can('invoices.view') || $this->isChamberOwner($user))
            && $this->sameChamber($user, $payment);
    }

    public function create(User $user): bool
    {
        return $this->canManageInvoices($user);
    }

    public function allocate(User $user, Payment $payment): bool
    {
        return $this->canManageInvoices($user) && $this->sameChamber($user, $payment);
    }
}