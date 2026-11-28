<?php

namespace App\Http\Controllers;

use App\Models\Client;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ClientsController extends Controller
{
    public function index(Request $request): Response
    {
        $chamberId = (int) app('current_chamber_id');

        $clients = Client::forChamber($chamberId)
            ->latest()
            ->limit(100)
            ->get(['id', 'name', 'client_number', 'mobile', 'email', 'city', 'onboarding_status', 'created_at']);

        return Inertia::render('Clients/Index', [
            'clients' => $clients,
        ]);
    }
}
