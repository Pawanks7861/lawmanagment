<?php

namespace App\Policies;

use App\Domain\Finance\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\User;
use App\Policies\Concerns\ChamberFinanceAccess;

class InvoicePolicy
{
    use ChamberFinanceAccess;

    public function viewAny(User $user): bool
    {
        return $user->can('invoices.view') || $this->isChamberOwner($user);
    }

    public function view(User $user, Invoice $invoice): bool
    {
        return ($user->can('invoices.view') || $this->isChamberOwner($user))
            && $this->sameChamber($user, $invoice);
    }

    public function create(User $user): bool
    {
        return $this->canManageInvoices($user);
    }

    public function update(User $user, Invoice $invoice): bool
    {
        return $user->can('invoices.update')
            && $this->sameChamber($user, $invoice)
            && $this->invoiceStatus($invoice) === InvoiceStatus::Draft;
    }

    public function finalize(User $user, Invoice $invoice): bool
    {
        return $this->canManageInvoices($user) && $this->sameChamber($user, $invoice);
    }

    public function void(User $user, Invoice $invoice): bool
    {
        return ($user->can('invoices.delete') || $this->isChamberOwner($user))
            && $this->sameChamber($user, $invoice);
    }

    private function invoiceStatus(Invoice $invoice): InvoiceStatus
    {
        $raw = $invoice->status;

        return $raw instanceof InvoiceStatus
            ? $raw
            : InvoiceStatus::from((string) $raw);
    }
}