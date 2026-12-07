<?php

use App\Http\Controllers\Api\AuditLogController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CarrierController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ExceptionController;
use App\Http\Controllers\Api\GpsWebhookController;
use App\Http\Controllers\Api\LocationController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\PublicTrackingController;
use App\Http\Controllers\Api\SettingController;
use App\Http\Controllers\Api\ShipmentController;
use App\Http\Controllers\Api\ShipmentItemController;
use App\Http\Controllers\Api\TrackingController;
use App\Http\Controllers\Api\UserManagementController;
use App\Models\User;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes (no auth required)
|--------------------------------------------------------------------------
*/
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login',    [AuthController::class, 'login']);

/** Public shipment tracking — no login required */
Route::get('/track/{shipmentNumber}', [PublicTrackingController::class, 'show']);

/** GPS IoT Webhook — authenticated by X-GPS-API-Key header, NOT Sanctum */
Route::post('/webhook/gps',       [GpsWebhookController::class, 'receive']);
Route::post('/webhook/gps/batch', [GpsWebhookController::class, 'receiveBatch']);

/*
|--------------------------------------------------------------------------
| Authenticated Routes (Sanctum + active middleware)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:sanctum', 'active'])->group(function (): void {

    // ── Auth ────────────────────────────────────────────────────────────────
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user',    [AuthController::class, 'user']);

    // ── Dashboard & Reports ─────────────────────────────────────────────────
    Route::prefix('dashboard')->group(function (): void {
        Route::get('/stats',           [DashboardController::class, 'stats']);
        Route::get('/chart/status',    [DashboardController::class, 'chartByStatus']);
        Route::get('/chart/carrier',   [DashboardController::class, 'chartByCarrier']);
        Route::get('/chart/delay',     [DashboardController::class, 'chartDelayTrend']);
        Route::get('/recent-activity', [DashboardController::class, 'recentActivity']);
    });

    // ── Shipments ───────────────────────────────────────────────────────────
    Route::get('/shipments',                [ShipmentController::class, 'index']);
    Route::post('/shipments',               [ShipmentController::class, 'store']);
    Route::get('/shipments/{shipment}',     [ShipmentController::class, 'show']);
    Route::match(['put', 'patch'], '/shipments/{shipment}', [ShipmentController::class, 'update']);
    Route::delete('/shipments/{shipment}',  [ShipmentController::class, 'destroy']);

    // ── Shipment Items ──────────────────────────────────────────────────────
    Route::get('/shipments/{shipment}/items',         [ShipmentItemController::class, 'index']);
    Route::post('/shipments/{shipment}/items',        [ShipmentItemController::class, 'store']);
    Route::get('/shipments/{shipment}/items/{item}',  [ShipmentItemController::class, 'show']);
    Route::match(['put', 'patch'], '/shipments/{shipment}/items/{item}', [ShipmentItemController::class, 'update']);
    Route::delete('/shipments/{shipment}/items/{item}', [ShipmentItemController::class, 'destroy']);

    // ── Tracking ────────────────────────────────────────────────────────────
    Route::get('/shipments/{shipment}/tracking',      [TrackingController::class, 'index']);
    Route::post('/shipments/{shipment}/tracking',     [TrackingController::class, 'store']);
    Route::get('/shipments/{shipment}/live-tracking', [TrackingController::class, 'live']);
    Route::post('/shipments/{shipment}/gps',          [TrackingController::class, 'storeGps']);
    Route::post('/shipments/{shipment}/simulate',     [TrackingController::class, 'simulate']);

    // ── Exceptions ──────────────────────────────────────────────────────────
    Route::get('/shipments/{shipment}/exceptions',  [ExceptionController::class, 'index']);
    Route::post('/shipments/{shipment}/exceptions', [ExceptionController::class, 'store']);
    Route::patch('/exceptions/{shipmentException}', [ExceptionController::class, 'update']);

    // ── Carriers ────────────────────────────────────────────────────────────
    Route::get('/carriers', [CarrierController::class, 'index']);
    Route::post('/carriers', [CarrierController::class, 'store'])
        ->middleware('role:' . User::ROLE_ADMINISTRATOR);
    Route::get('/carriers/{carrier}', [CarrierController::class, 'show']);
    Route::match(['put', 'patch'], '/carriers/{carrier}', [CarrierController::class, 'update'])
        ->middleware('role:' . User::ROLE_ADMINISTRATOR);
    Route::delete('/carriers/{carrier}', [CarrierController::class, 'destroy'])
        ->middleware('role:' . User::ROLE_ADMINISTRATOR);

    // ── Locations ───────────────────────────────────────────────────────────
    Route::get('/locations', [LocationController::class, 'index']);
    Route::post('/locations', [LocationController::class, 'store'])
        ->middleware('role:' . User::ROLE_ADMINISTRATOR);
    Route::get('/locations/{location}', [LocationController::class, 'show']);
    Route::match(['put', 'patch'], '/locations/{location}', [LocationController::class, 'update'])
        ->middleware('role:' . User::ROLE_ADMINISTRATOR);
    Route::delete('/locations/{location}', [LocationController::class, 'destroy'])
        ->middleware('role:' . User::ROLE_ADMINISTRATOR);

    // ── External Integrations ───────────────────────────────────────────────
    Route::get('/external/geocode',  [LocationController::class, 'geocode']);
    Route::get('/external/weather',  [LocationController::class, 'weather']);

    // ── Notifications ───────────────────────────────────────────────────────
    Route::get('/notifications',                      [NotificationController::class, 'index']);
    Route::get('/notifications/unread-count',         [NotificationController::class, 'unreadCount']);
    Route::post('/notifications/mark-all-read',       [NotificationController::class, 'markAllRead']);
    Route::patch('/notifications/{notification}',     [NotificationController::class, 'markRead']);
    Route::delete('/notifications/{notification}',    [NotificationController::class, 'destroy']);

    // ── User Management (Admin only) ────────────────────────────────────────
    Route::middleware('role:' . User::ROLE_ADMINISTRATOR)->prefix('users')->group(function (): void {
        Route::get('/',                     [UserManagementController::class, 'index']);
        Route::post('/',                    [UserManagementController::class, 'store']);
        Route::get('/{user}',               [UserManagementController::class, 'show']);
        Route::match(['put', 'patch'], '/{user}', [UserManagementController::class, 'update']);
        Route::delete('/{user}',            [UserManagementController::class, 'destroy']);
        Route::patch('/{user}/toggle-active', [UserManagementController::class, 'toggleActive']);
    });

    // ── Audit Logs (Admin only) ─────────────────────────────────────────────
    Route::middleware('role:' . User::ROLE_ADMINISTRATOR)->prefix('audit-logs')->group(function (): void {
        Route::get('/',       [AuditLogController::class, 'index']);
        Route::get('/{auditLog}', [AuditLogController::class, 'show']);
    });

    // ── Settings (Admin only) ───────────────────────────────────────────────
    Route::middleware('role:' . User::ROLE_ADMINISTRATOR)->prefix('settings')->group(function (): void {
        Route::get('/',          [SettingController::class, 'index']);
        Route::get('/{key}',     [SettingController::class, 'show']);
        Route::put('/{key}',     [SettingController::class, 'update']);
        Route::delete('/{key}',  [SettingController::class, 'destroy']);
    });
});
