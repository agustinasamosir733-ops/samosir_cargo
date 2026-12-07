<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Carrier;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $shipmentBase = Shipment::query();
        if ($user->isCustomer()) {
            $shipmentBase->where('customer_id', $user->id);
        }

        $totalShipments = (clone $shipmentBase)->count();
        $inTransitCount = (clone $shipmentBase)->where('status', Shipment::STATUS_IN_TRANSIT)->count();
        $deliveredCount = (clone $shipmentBase)->where('status', Shipment::STATUS_DELIVERED)->count();
        $delayedCount = (clone $shipmentBase)->where('is_delayed', true)->count();

        $openExceptionsQuery = ShipmentException::query()
            ->where('status', '!=', ShipmentException::STATUS_RESOLVED);

        if ($user->isCustomer()) {
            $openExceptionsQuery->whereHas('shipment', fn ($q) => $q->where('customer_id', $user->id));
        }
        $openExceptionsCount = $openExceptionsQuery->count();

        $delayRate = $totalShipments > 0 ? round(($delayedCount / $totalShipments) * 100, 1) : 0.0;

        $statusCounts = [];
        foreach (Shipment::STATUSES as $status) {
            $statusCounts[$status] = (clone $shipmentBase)->where('status', $status)->count();
        }

        $carrierStats = Carrier::query()
            ->withCount(['shipments' => function ($query) use ($user): void {
                if ($user->isCustomer()) {
                    $query->where('customer_id', $user->id);
                }
            }])
            ->orderByDesc('shipments_count')
            ->get()
            ->map(fn (Carrier $c) => [
                'name' => $c->code,
                'full_name' => $c->name,
                'count' => $c->shipments_count,
            ]);

        $recentShipments = (clone $shipmentBase)
            ->with(['customer', 'carrier', 'originLocation', 'destinationLocation'])
            ->latest('created_at')
            ->limit(6)
            ->get();

        $recentTrackingQuery = TrackingEvent::query()
            ->with(['shipment', 'recorder'])
            ->latest('event_time')
            ->latest('id');

        if ($user->isCustomer()) {
            $recentTrackingQuery->whereHas('shipment', fn ($q) => $q->where('customer_id', $user->id));
        }
        $recentTrackingActivities = $recentTrackingQuery->limit(8)->get();

        return view('dashboard.index', [
            'stats' => [
                'total_shipments' => $totalShipments,
                'in_transit' => $inTransitCount,
                'delivered' => $deliveredCount,
                'delayed' => $delayedCount,
                'open_exceptions' => $openExceptionsCount,
                'delay_rate' => $delayRate,
            ],
            'statusCounts' => $statusCounts,
            'carrierStats' => $carrierStats,
            'recentShipments' => $recentShipments,
            'recentTrackingActivities' => $recentTrackingActivities,
        ]);
    }
}
