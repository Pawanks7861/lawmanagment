<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class InvoicesController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Invoice::class);

        $chamberId = (int) app('current_chamber_id');

        $invoices = Invoice::forChamber($chamberId)
            ->latest()
            ->limit(100)
            ->get(['id', 'invoice_number', 'status', 'total_amount', 'invoice_date', 'created_at']);

        return Inertia::render('Fees/Invoices', [
            'invoices' => $invoices,
        ]);
    }
}
