<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EmergencyController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\DriverController;
use App\Http\Controllers\Admin\DeliveryController;
use App\Http\Controllers\Admin\VehicleController;
use App\Http\Controllers\Admin\MonitoringController;
use App\Http\Controllers\Admin\ConflictController;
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

        // Emergencies & SOS
        Route::get('emergencies', [EmergencyController::class, 'index'])->name('emergencies.index');
        Route::post('emergencies/{id}/status', [EmergencyController::class, 'updateStatus'])->name('emergencies.updateStatus');

        // Users, Roles & Device Sessions
        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::post('users', [UserController::class, 'store'])->name('users.store');
        Route::patch('users/{id}/role', [UserController::class, 'updateRole'])->name('users.updateRole');
        Route::patch('users/{id}/status', [UserController::class, 'updateStatus'])->name('users.updateStatus');
        Route::post('users/{id}/reset-password', [UserController::class, 'resetPassword'])->name('users.resetPassword');
        Route::post('users/sessions/{sessionId}/revoke', [UserController::class, 'revokeSession'])->name('users.sessions.revoke');
        Route::post('users/{id}/revoke-all', [UserController::class, 'revokeAllUserSessions'])->name('users.revokeAll');

        // Drivers Registry & Location History
        Route::get('drivers', [DriverController::class, 'index'])->name('drivers.index');
        Route::get('drivers/{id}', [DriverController::class, 'show'])->name('drivers.show');

        // Deliveries Oversight, POD Review & Controlled Override
        Route::get('deliveries', [DeliveryController::class, 'index'])->name('deliveries.index');
        Route::get('deliveries/{id}', [DeliveryController::class, 'show'])->where('id', '(?!create$).+')->name('deliveries.show');
        Route::post('deliveries/{id}/complete', [DeliveryController::class, 'complete'])->name('deliveries.complete');
        Route::post('deliveries/{id}/cancel', [DeliveryController::class, 'cancel'])->name('deliveries.cancel');
        Route::post('deliveries/{id}/override', [DeliveryController::class, 'override'])->name('deliveries.override');

        // Vehicles CRUD & Assignment
        Route::get('vehicles', [VehicleController::class, 'index'])->name('vehicles.index');
        Route::post('vehicles', [VehicleController::class, 'store'])->name('vehicles.store');
        Route::patch('vehicles/{id}', [VehicleController::class, 'update'])->name('vehicles.update');
        Route::post('vehicles/{id}/assign', [VehicleController::class, 'assign'])->name('vehicles.assign');
        Route::delete('vehicles/{id}', [VehicleController::class, 'destroy'])->name('vehicles.destroy');

        // Offline / Sync Conflicts & POD Review
        Route::get('conflicts', [ConflictController::class, 'index'])->name('conflicts.index');
        Route::post('conflicts/{id}/resolve', [ConflictController::class, 'resolve'])->name('conflicts.resolve');

        // System Health & Monitoring
        Route::get('monitoring', [MonitoringController::class, 'index'])->name('monitoring.index');
        Route::get('monitoring/ping', [MonitoringController::class, 'ping'])->name('monitoring.ping');

        // Append-Only Audit Trail
        Route::get('audit-logs', [AuditLogController::class, 'index'])->name('audit.index');
    });
});
