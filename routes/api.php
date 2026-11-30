<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CarrierController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ExceptionController;
use App\Http\Controllers\Api\GeocodeController;
use App\Http\Controllers\Api\ReverseGeocodeController;
use App\Http\Controllers\Api\LocationController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\ShipmentController;
use App\Http\Controllers\Api\TrackingController;
use App\Http\Controllers\Api\WeatherController;
use Illuminate\Support\Facades\Route;

// Public (rate limited)
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:20,1');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:20,1');

// Authenticated (Sanctum bearer token)
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);
    Route::get('/dashboard', DashboardController::class);

    // The names must differ from the web routes (shipments.index, shipments.show, ...). With the same names the
    // sidebar link, the "Open" buttons and the "New shipment" form pointed to /api/... and showed "Unauthenticated".
    Route::apiResource('shipments', ShipmentController::class)->names([
        'index' => 'api.shipments.index',
        'store' => 'api.shipments.store',
        'show' => 'api.shipments.show',
        'update' => 'api.shipments.update',
        'destroy' => 'api.shipments.destroy',
    ]);
    Route::get('/shipments/{shipment}/tracking', [TrackingController::class, 'index']);
    Route::post('/shipments/{shipment}/tracking', [TrackingController::class, 'store']);
    Route::get('/shipments/{shipment}/exceptions', [ExceptionController::class, 'index']);
    Route::post('/shipments/{shipment}/exceptions', [ExceptionController::class, 'store']);
    Route::get('/shipments/{shipment}/weather', WeatherController::class);
    Route::patch('/exceptions/{exception}', [ExceptionController::class, 'update']);

    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'read']);

    Route::middleware('role:admin,operator')->group(function () {
        Route::get('/carriers', [CarrierController::class, 'index']);
        Route::get('/locations', [LocationController::class, 'index']);
        Route::get('/geocode', GeocodeController::class);
        Route::get('/geocode/reverse', ReverseGeocodeController::class);
    });

    Route::middleware('role:admin')->group(function () {
        Route::post('/carriers', [CarrierController::class, 'store']);
        Route::post('/locations', [LocationController::class, 'store']);
    });
});
