<?php

namespace App\Http\Controllers;

use App\Models\Location;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LocationController extends Controller
{
    /**
     * Display a listing of international ports, airports, and hubs.
     */
    public function index(): View
    {
        $locations = Location::withCount(['originShipments', 'destinationShipments'])
            ->orderBy('country_code')
            ->orderBy('name')
            ->get();

        return view('locations.index', compact('locations'));
    }
}
