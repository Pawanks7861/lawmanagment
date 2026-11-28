<?php

namespace App\Http\Controllers;

use App\Models\Document;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DocumentsController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Document::class);

        $chamberId = (int) app('current_chamber_id');

        $documents = Document::forChamber($chamberId)
            ->latest()
            ->limit(100)
            ->get(['id', 'title', 'document_type', 'scan_status', 'created_at']);

        return Inertia::render('Documents/Index', [
            'documents' => $documents,
        ]);
    }
}
