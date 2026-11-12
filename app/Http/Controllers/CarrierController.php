<?php

namespace App\Http\Controllers;

use App\Models\Carrier;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CarrierController extends Controller
{
    /**
     * Display a listing of freight carriers.
     */
    public function index(): View
    {
        $carriers = Carrier::withCount('shipments')->orderBy('name')->get();

        return view('carriers.index', compact('carriers'));
    }
}
