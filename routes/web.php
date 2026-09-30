<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\FleetTrackingController;
use App\Http\Controllers\Admin\EmergencyController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\DriverController;
use App\Http\Controllers\Admin\DeliveryController;
use App\Http\Controllers\Admin\VehicleController;
use App\Http\Controllers\Admin\MonitoringController;
use App\Http\Controllers\Admin\ConflictController;
use App\Http\Controllers\Admin\CommunicationController;
use App\Http\Controllers\Admin\AuditLogController;

// Root redirect to Admin Dashboard
Route::get('/', function () {
    return redirect()->route('admin.dashboard');
});

// Admin Authentication Routes
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->name('login.submit');
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');

    // Protected Admin Routes
    Route::middleware(['admin.auth'])->group(function () {
        // Dashboard
        Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('dashboard/telemetry', [DashboardController::class, 'telemetry'])->name('dashboard.telemetry');

        // Live Fleet & GPS Tracking
        Route::get('fleet', [FleetTrackingController::class, 'index'])->name('fleet.index');
        Route::get('fleet/locations-api', [FleetTrackingController::class, 'locationsApi'])->name('fleet.locationsApi');
        Route::get('fleet/drivers/{id}/history', [FleetTrackingController::class, 'driverHistory'])->name('fleet.driverHistory');

        // Emergencies & SOS
        Route::get('emergencies', [EmergencyController::class, 'index'])->name('emergencies.index');
        Route::get('emergencies/{id}', [EmergencyController::class, 'show'])->name('emergencies.show');
        Route::post('emergencies/{id}/status', [EmergencyController::class, 'updateStatus'])->name('emergencies.updateStatus');

        // Users & Roles
        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::post('users', [UserController::class, 'store'])->name('users.store');
        Route::patch('users/{id}/role', [UserController::class, 'updateRole'])->name('users.updateRole');
        Route::patch('users/{id}/status', [UserController::class, 'updateStatus'])->name('users.updateStatus');
        Route::post('users/{id}/reset-password', [UserController::class, 'resetPassword'])->name('users.resetPassword');

        // Drivers Management
        Route::get('drivers', [DriverController::class, 'index'])->name('drivers.index');
        Route::get('drivers/{id}', [DriverController::class, 'show'])->name('drivers.show');

        // Deliveries
        Route::get('deliveries', [DeliveryController::class, 'index'])->name('deliveries.index');
        Route::get('deliveries/create', [DeliveryController::class, 'create'])->name('deliveries.create');
        Route::post('deliveries', [DeliveryController::class, 'store'])->name('deliveries.store');
        Route::get('deliveries/{id}', [DeliveryController::class, 'show'])->name('deliveries.show');
        Route::post('deliveries/{id}/complete', [DeliveryController::class, 'complete'])->name('deliveries.complete');
        Route::post('deliveries/{id}/cancel', [DeliveryController::class, 'cancel'])->name('deliveries.cancel');

        // Vehicles
        Route::get('vehicles', [VehicleController::class, 'index'])->name('vehicles.index');
        Route::post('vehicles', [VehicleController::class, 'store'])->name('vehicles.store');

        // System Health & Monitoring
        Route::get('monitoring', [MonitoringController::class, 'index'])->name('monitoring.index');
        Route::get('monitoring/ping', [MonitoringController::class, 'ping'])->name('monitoring.ping');

        // Offline / Sync Conflicts
        Route::get('conflicts', [ConflictController::class, 'index'])->name('conflicts.index');
        Route::post('conflicts/{id}/resolve', [ConflictController::class, 'resolve'])->name('conflicts.resolve');

        // Communications & Dispatch Messages
        Route::get('communication', [CommunicationController::class, 'index'])->name('communication.index');
        Route::post('communication/{id}/send', [CommunicationController::class, 'sendMessage'])->name('communication.send');

        // Audit Trail
        Route::get('audit-logs', [AuditLogController::class, 'index'])->name('audit.index');
    });
});
