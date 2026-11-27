<?php

namespace App\Http\Controllers\Api\V1\Portal;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Services\ClientPortalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PortalInvoiceController extends Controller
{
    public function __construct(private readonly ClientPortalService $portal) {}

    public function index(Request $request): JsonResponse
    {
        $matterIds = $this->portal->mattersQuery($request->user())->pluck('id');

        if (! class_exists(Invoice::class)) {
            return response()->json(['data' => []]);
        }

        $invoices = Invoice::query()
            ->whereIn('matter_id', $matterIds)
            ->orderByDesc('created_at')
            ->paginate(30);

        return response()->json(['data' => $invoices]);
    }
}