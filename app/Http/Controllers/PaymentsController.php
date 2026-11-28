<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PaymentsController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Payment::class);

        $chamberId = (int) app('current_chamber_id');

        return Inertia::render('Fees/Payments', [
            'payments' => Payment::forChamber($chamberId)
                ->with(['client:id,name'])
                ->latest('payment_date')
                ->limit(100)
                ->get(['id', 'client_id', 'payment_number', 'amount', 'payment_date', 'payment_method', 'reference']),
        ]);
    }
}
