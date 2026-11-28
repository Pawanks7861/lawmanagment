<?php

namespace App\Http\Controllers;

use App\Models\CauseList;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CauseListsController extends Controller
{
    public function index(Request $request): Response
    {
        $chamberId = (int) app('current_chamber_id');

        return Inertia::render('CauseLists/Index', [
            'causeLists' => CauseList::forChamber($chamberId)
                ->latest()
                ->limit(100)
                ->get(),
        ]);
    }
}
