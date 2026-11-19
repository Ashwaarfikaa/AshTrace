<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Carrier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CarrierApiController extends Controller
{
    public function index(): JsonResponse
    {
        $this->authorize('viewAny', Carrier::class);

        $carriers = Carrier::where('is_active', true)->orderBy('name')->get();

        return response()->json([
            'success' => true,
            'data' => $carriers,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', Carrier::class);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', 'unique:carriers,code'],
            'name' => ['required', 'string', 'max:150'],
            'mode' => ['required', 'in:SEA,AIR,ROAD,MULTIMODAL'],
            'contact_email' => ['required', 'email', 'max:150'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'tracking_url_template' => ['nullable', 'string', 'max:255'],
        ]);

        $carrier = Carrier::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Carrier created successfully.',
            'data' => $carrier,
        ], 201);
    }
}

