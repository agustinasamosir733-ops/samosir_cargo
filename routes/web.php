<?php

use App\Http\Controllers\Web\AuditLogController;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\CarrierController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\ExceptionController;
use App\Http\Controllers\Web\LocationController;
use App\Http\Controllers\Web\NotificationController;
use App\Http\Controllers\Web\ReportController;
use App\Http\Controllers\Web\SettingController;
use App\Http\Controllers\Web\ShipmentController;
use App\Http\Controllers\Web\TrackingController;
use App\Http\Controllers\Web\UserController;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Shipments (all authenticated users; Customer scoped in Service/Policy)
    Route::get('/shipments', [ShipmentController::class, 'index'])->name('shipments.index');
    Route::middleware('role:' . User::ROLE_ADMINISTRATOR . ',' . User::ROLE_LOGISTICS_OPERATOR)->group(function (): void {
        Route::get('/shipments/create', [ShipmentController::class, 'create'])->name('shipments.create');
        Route::post('/shipments', [ShipmentController::class, 'store'])->name('shipments.store');
        Route::get('/shipments/{shipment}/edit', [ShipmentController::class, 'edit'])->name('shipments.edit');
        Route::put('/shipments/{shipment}', [ShipmentController::class, 'update'])->name('shipments.update');
        Route::delete('/shipments/{shipment}', [ShipmentController::class, 'destroy'])->name('shipments.destroy');
    });
    Route::get('/shipments/{shipment}', [ShipmentController::class, 'show'])->name('shipments.show');

    // Tracking Timeline & Map
    Route::get('/tracking', [TrackingController::class, 'index'])->name('tracking.index');
    Route::post('/shipments/{shipment}/tracking', [TrackingController::class, 'store'])
        ->middleware('role:' . User::ROLE_ADMINISTRATOR . ',' . User::ROLE_LOGISTICS_OPERATOR)
        ->name('shipments.tracking.store');

    // Exceptions (Customer views own; Admin & Operator manage)
    Route::get('/exceptions', [ExceptionController::class, 'index'])->name('exceptions.index');
    Route::middleware('role:' . User::ROLE_ADMINISTRATOR . ',' . User::ROLE_LOGISTICS_OPERATOR)->group(function (): void {
        Route::post('/exceptions', [ExceptionController::class, 'storeFromIndex'])->name('exceptions.store');
        Route::post('/shipments/{shipment}/exceptions', [ExceptionController::class, 'store'])->name('shipments.exceptions.store');
        Route::patch('/exceptions/{shipmentException}', [ExceptionController::class, 'update'])->name('exceptions.update');
    });

    // Notifications (All authenticated users, scoped to own)
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    // Carriers, Locations, Reports (Operator + Admin; CRUD only Admin)
    Route::middleware('role:' . User::ROLE_ADMINISTRATOR . ',' . User::ROLE_LOGISTICS_OPERATOR)->group(function (): void {
        Route::get('/carriers', [CarrierController::class, 'index'])->name('carriers.index');
        Route::get('/locations', [LocationController::class, 'index'])->name('locations.index');
        Route::get('/locations/geocode', [LocationController::class, 'geocode'])->name('locations.geocode');
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export', [ReportController::class, 'exportCsv'])->name('reports.export');
    });

    // Admin Only Routes
    Route::middleware('role:' . User::ROLE_ADMINISTRATOR)->group(function (): void {
        Route::post('/carriers', [CarrierController::class, 'store'])->name('carriers.store');
        Route::put('/carriers/{carrier}', [CarrierController::class, 'update'])->name('carriers.update');
        Route::delete('/carriers/{carrier}', [CarrierController::class, 'destroy'])->name('carriers.destroy');

        Route::post('/locations', [LocationController::class, 'store'])->name('locations.store');
        Route::put('/locations/{location}', [LocationController::class, 'update'])->name('locations.update');
        Route::delete('/locations/{location}', [LocationController::class, 'destroy'])->name('locations.destroy');

        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');

        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');

        Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
        Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
    });
});
