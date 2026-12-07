<?php

use App\Http\Controllers\Api\GeoController;
use App\Http\Controllers\Web\AuditLogController;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\CarrierController;
use App\Http\Controllers\Web\CorridorController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\ExceptionController;
use App\Http\Controllers\Web\LocaleController;
use App\Http\Controllers\Web\LocationController;
use App\Http\Controllers\Web\NotificationController;
use App\Http\Controllers\Web\SettingController;
use App\Http\Controllers\Web\ShipmentController;
use App\Http\Controllers\Web\TrackingController;
use App\Http\Controllers\Web\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));
Route::post('/locale', LocaleController::class)->name('locale.update');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::resource('shipments', ShipmentController::class);
    Route::get('shipments/{shipment}/weather', [GeoController::class, 'weather'])->name('shipments.weather');
    Route::post('shipments/{shipment}/tracking', [TrackingController::class, 'store'])->name('shipments.tracking.store');
    Route::post('shipments/{shipment}/exceptions', [ExceptionController::class, 'store'])->name('shipments.exceptions.store');

    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.readAll');
    Route::post('notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');

    Route::middleware('role:admin,operator')->group(function () {
        Route::get('exceptions', [ExceptionController::class, 'index'])->name('exceptions.index');
        Route::patch('exceptions/{exception}', [ExceptionController::class, 'update'])->name('exceptions.update');
        Route::get('geocode', [GeoController::class, 'geocode'])->name('geocode');
        Route::resource('carriers', CarrierController::class)->except(['show', 'create']);
        Route::resource('locations', LocationController::class)->except(['show', 'create']);
        Route::resource('corridors', CorridorController::class)->except(['show', 'create', 'edit']);
    });

    Route::middleware('role:admin')->group(function () {
        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::patch('users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::get('audit-logs', [AuditLogController::class, 'index'])->name('audit.index');
        Route::get('settings', [SettingController::class, 'edit'])->name('settings.edit');
        Route::patch('settings', [SettingController::class, 'update'])->name('settings.update');
    });
});
