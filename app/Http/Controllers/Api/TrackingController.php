<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SimulateTrackingRequest;
use App\Http\Requests\StoreLiveGpsRequest;
use App\Http\Requests\StoreTrackingEventRequest;
use App\Models\Shipment;
use App\Services\TrackingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class TrackingController extends Controller
{
    public function __construct(
        private readonly TrackingService $trackingService
    ) {
    }

    public function index(Shipment $shipment): JsonResponse
    {
        Gate::authorize('view', $shipment);

        $shipment->load([
            'originLocation',
            'destinationLocation',
            'trackingEvents.hubLocation',
            'trackingEvents.recorder:id,name,role',
            'trackingEvents.creator:id,name,role',
        ]);

        $events = $shipment->trackingEvents;
        $latest = $events->last();

        return response()->json([
            'shipment_id' => $shipment->id,
            'shipment_number' => $shipment->shipment_number,
            'status' => $shipment->status,
            'current_location' => $latest?->location ?? $latest?->location_name ?? $shipment->originLocation?->name,
            'origin' => $shipment->originLocation,
            'destination' => $shipment->destinationLocation,
            'timeline' => $events,
        ], 200);
    }

    public function live(Shipment $shipment): JsonResponse
    {
        Gate::authorize('view', $shipment);

        return response()->json(
            $this->trackingService->getLiveTrackingState($shipment),
            200
        );
    }

    public function store(StoreTrackingEventRequest $request, Shipment $shipment): JsonResponse
    {
        Gate::authorize('addTracking', $shipment);

        $event = $this->trackingService->addEvent($shipment, $request->validated(), $request->user());

        return response()->json([
            'message' => 'Tracking event recorded successfully.',
            'data' => $event,
            'shipment_status' => $shipment->fresh()->status,
        ], 201);
    }

    public function storeGps(StoreLiveGpsRequest $request, Shipment $shipment): JsonResponse
    {
        Gate::authorize('addTracking', $shipment);

        $event = $this->trackingService->recordGpsPosition($shipment, $request->validated(), $request->user());

        return response()->json([
            'message' => 'Live GPS coordinate recorded successfully.',
            'data' => $event,
            'live' => $this->trackingService->getLiveTrackingState($shipment->fresh()),
        ], 201);
    }

    public function simulate(SimulateTrackingRequest $request, Shipment $shipment): JsonResponse
    {
        Gate::authorize('addTracking', $shipment);

        $event = $this->trackingService->simulateStep($shipment, $request->validated(), $request->user());

        return response()->json([
            'message' => 'Simulation tracking step recorded (labeled SIMULATION).',
            'data' => $event,
            'live' => $this->trackingService->getLiveTrackingState($shipment->fresh()),
        ], 201);
    }
}
