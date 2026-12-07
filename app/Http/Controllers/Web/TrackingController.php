<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTrackingEventRequest;
use App\Models\Location;
use App\Models\Shipment;
use App\Services\TrackingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TrackingController extends Controller
{
    public function __construct(
        private readonly TrackingService $trackingService
    ) {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $shipmentsQuery = Shipment::query()
            ->with(['originLocation', 'destinationLocation', 'carrier', 'latestTrackingEvent'])
            ->latest('updated_at');

        if ($user->isCustomer()) {
            $shipmentsQuery->where('customer_id', $user->id);
        }

        $shipmentsList = (clone $shipmentsQuery)->get();

        $selectedShipment = null;
        if ($request->filled('shipment_number')) {
            $term = trim((string) $request->input('shipment_number'));
            $selectedShipment = (clone $shipmentsQuery)
                ->where('shipment_number', 'like', "%{$term}%")
                ->first();
        } elseif ($request->filled('shipment_id')) {
            $selectedShipment = (clone $shipmentsQuery)
                ->where('id', $request->integer('shipment_id'))
                ->first();
        } else {
            $selectedShipment = $shipmentsList->first();
        }

        if ($selectedShipment) {
            Gate::authorize('view', $selectedShipment);
            $selectedShipment->load([
                'customer',
                'carrier',
                'originLocation',
                'destinationLocation',
                'trackingEvents.hubLocation',
                'trackingEvents.recorder',
                'exceptions',
            ]);
        }

        $allowedNextStatuses = $selectedShipment
            ? config('cargotrace.status_transitions.' . $selectedShipment->status, [])
            : [];

        $liveState = $selectedShipment
            ? $this->trackingService->getLiveTrackingState($selectedShipment)
            : null;

        return view('tracking.index', [
            'shipmentsList' => $shipmentsList,
            'selectedShipment' => $selectedShipment,
            'liveState' => $liveState,
            'locations' => Location::where('is_active', true)->orderBy('name')->get(),
            'allowedNextStatuses' => $allowedNextStatuses,
            'searchTerm' => $request->input('shipment_number', ''),
        ]);
    }

    public function store(StoreTrackingEventRequest $request, Shipment $shipment): RedirectResponse
    {
        Gate::authorize('addTracking', $shipment);

        $this->trackingService->addEvent($shipment, $request->validated(), $request->user());

        return back()->with('success', "Tracking event recorded for {$shipment->shipment_number}.");
    }
}
