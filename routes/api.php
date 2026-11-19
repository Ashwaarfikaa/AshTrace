<?php

use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\CarrierApiController;
use App\Http\Controllers\Api\DashboardApiController;
use App\Http\Controllers\Api\ExceptionApiController;
use App\Http\Controllers\Api\LocationApiController;
use App\Http\Controllers\Api\ShipmentApiController;
use App\Http\Controllers\Api\ShipmentExceptionApiController;
use App\Http\Controllers\Api\ShipmentTrackingApiController;
use App\Http\Controllers\LocationGeocodeController;
use App\Http\Controllers\ShipmentWeatherController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| REST API (prefix /api) - JSON only, Sanctum bearer tokens
|--------------------------------------------------------------------------
| Success: 200 / 201 with the payload in "data".
| Errors : 401 unauthenticated, 403 forbidden, 404 not found, 422 validation, 429 throttled.
*/

// Credential endpoints: strict rate limit against brute force
Route::name('api.')->middleware('throttle:api-auth')->group(function () {
    Route::post('/register', [AuthApiController::class, 'register']);
    Route::post('/login', [AuthApiController::class, 'login']);
});

Route::name('api.')->middleware(['auth:sanctum', 'active', 'throttle:api'])->group(function () {
    Route::post('/logout', [AuthApiController::class, 'logout']);
    Route::get('/user', [AuthApiController::class, 'user']);

    Route::get('/dashboard', DashboardApiController::class);

    // Shipments
    Route::apiResource('shipments', ShipmentApiController::class);
    Route::post('/shipments/{shipment}/cancel', [ShipmentApiController::class, 'cancel']);
    Route::get('/shipments/{shipment}/weather', ShipmentWeatherController::class);

    // Tracking timeline (append-only)
    Route::get('/shipments/{shipment}/tracking', [ShipmentTrackingApiController::class, 'index']);
    Route::post('/shipments/{shipment}/tracking', [ShipmentTrackingApiController::class, 'store']);

    // Exceptions
    Route::get('/shipments/{shipment}/exceptions', [ShipmentExceptionApiController::class, 'index']);
    Route::post('/shipments/{shipment}/exceptions', [ShipmentExceptionApiController::class, 'store']);
    Route::patch('/exceptions/{exception}', [ExceptionApiController::class, 'update']);

    // Master data
    Route::get('/carriers', [CarrierApiController::class, 'index']);
    Route::post('/carriers', [CarrierApiController::class, 'store']);
    Route::get('/locations/geocode', LocationGeocodeController::class)->middleware('throttle:geocode')->name('locations.geocode');
    Route::get('/locations', [LocationApiController::class, 'index']);
    Route::post('/locations', [LocationApiController::class, 'store']);
});
