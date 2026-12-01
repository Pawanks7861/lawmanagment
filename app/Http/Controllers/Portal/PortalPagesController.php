<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class PortalPagesController extends Controller
{
    public function matters(): Response
    {
        return Inertia::render('Portal/Matters', [
            'matters' => [],
        ]);
    }

    public function hearings(): Response
    {
        return Inertia::render('Portal/Hearings', [
            'hearings' => [],
        ]);
    }

    public function documents(): Response
    {
        return Inertia::render('Portal/Documents', [
            'documents' => [],
        ]);
    }

    public function invoices(): Response
    {
        return Inertia::render('Portal/Invoices', [
            'invoices' => [],
        ]);
    }

    public function messages(): Response
    {
        return Inertia::render('Portal/Messages', [
            'messages' => [],
        ]);
    }

    public function profile(): Response
    {
        return Inertia::render('Portal/Profile');
    }
}
