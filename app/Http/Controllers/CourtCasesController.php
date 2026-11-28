<?php

namespace App\Http\Controllers;

use App\Models\CourtCase;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CourtCasesController extends Controller
{
    public function index(Request $request): Response
    {
        $chamberId = (int) app('current_chamber_id');

        return Inertia::render('CourtCases/Index', [
            'cases' => CourtCase::forChamber($chamberId)
                ->with(['matter:id,title,matter_number', 'court:id,name'])
                ->latest()
                ->limit(100)
                ->get(['id', 'matter_id', 'court_id', 'case_number', 'cnr_number', 'title', 'case_type', 'status', 'filing_date']),
        ]);
    }
}
