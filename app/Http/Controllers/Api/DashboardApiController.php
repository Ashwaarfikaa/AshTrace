<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardApiController extends Controller
{
    /** GET /api/dashboard - the same database-driven metrics as the web dashboard (scoped to the caller). */
    public function __invoke(Request $request, DashboardService $dashboard): JsonResponse
    {
        $summary = $dashboard->summary($request->user());
        unset($summary['attention']); // Eloquent collections are for the HTML view only

        return response()->json(['success' => true, 'data' => $summary]);
    }
}
