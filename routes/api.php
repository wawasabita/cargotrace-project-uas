<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CarrierController;
use App\Http\Controllers\Api\CorridorController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ExceptionController;
use App\Http\Controllers\Api\GeoController;
use App\Http\Controllers\Api\LocationController;
use App\Http\Controllers\Api\ShipmentController;
use App\Http\Controllers\Api\TrackingController;
use Illuminate\Support\Facades\Route;

Route::name('api.')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/user', [AuthController::class, 'user']);

        Route::apiResource('shipments', ShipmentController::class);
        Route::get('shipments/{shipment}/tracking', [TrackingController::class, 'index']);
        Route::post('shipments/{shipment}/tracking', [TrackingController::class, 'store']);
        Route::get('shipments/{shipment}/exceptions', [ExceptionController::class, 'index']);
        Route::post('shipments/{shipment}/exceptions', [ExceptionController::class, 'store']);
        Route::patch('exceptions/{exception}', [ExceptionController::class, 'update']);
        Route::get('shipments/{shipment}/weather', [GeoController::class, 'weather']);

        Route::get('carriers', [CarrierController::class, 'index']);
        Route::post('carriers', [CarrierController::class, 'store']);
        Route::get('corridors', [CorridorController::class, 'index']);
        Route::post('corridors', [CorridorController::class, 'store']);
        Route::patch('corridors/{corridor}', [CorridorController::class, 'update']);
        Route::get('locations', [LocationController::class, 'index']);
        Route::post('locations', [LocationController::class, 'store']);

        Route::get('geocode', [GeoController::class, 'geocode']);
        Route::get('dashboard', DashboardController::class);
    });
});
