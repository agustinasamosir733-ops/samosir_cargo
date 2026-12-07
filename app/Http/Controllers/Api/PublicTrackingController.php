<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Services\EtaService;
use Illuminate\Http\JsonResponse;

class PublicTrackingController extends Controller
{
    public function __construct(
        private readonly EtaService $etaService
    ) {
    }

    /**
     * GET /api/track/{shipment_number}
     * Public endpoint — no authentication required.
     * Returns limited shipment info suitable for customer-facing tracking pages.
     */
    public function show(string $shipmentNumber): JsonResponse
    {
        $shipment = Shipment::query()
            ->where('shipment_number', strtoupper(trim($shipmentNumber)))
            ->with([
                'carrier:id,name,code,mode',
                'originLocation:id,name,city,country',
                'destinationLocation:id,name,city,country',
                'trackingEvents' => fn ($q) => $q->orderBy('event_time')->select([
                    'id', 'shipment_id', 'status', 'event_type',
                    'location_name', 'latitude', 'longitude',
                    'description', 'event_time', 'is_simulation', 'tracking_source',
                ]),
                'exceptions' => fn ($q) => $q
                    ->where('status', '!=', 'RESOLVED')
                    ->select(['id', 'shipment_id', 'type', 'description', 'status', 'detected_at']),
            ])
            ->first();

        if (! $shipment) {
            return response()->json([
                'message' => 'Shipment not found. Please check the tracking number and try again.',
            ], 404);
        }

        $eta = $this->etaService->evaluate($shipment);

        return response()->json([
            'data' => [
                'shipment_number'    => $shipment->shipment_number,
                'reference_number'   => $shipment->reference_number,
                'status'             => $shipment->status,
                'cargo_type'         => $shipment->cargo_type,
                'is_delayed'         => $shipment->is_delayed,
                'delay_severity'     => $shipment->delay_severity,
                'delay_hours'        => $shipment->delay_hours,
                'expected_departure' => $shipment->expected_departure,
                'expected_arrival'   => $shipment->expected_arrival,
                'estimated_arrival'  => $shipment->estimated_arrival,
                'carrier'            => $shipment->carrier,
                'origin'             => $shipment->originLocation,
                'destination'        => $shipment->destinationLocation,
                'tracking_timeline'  => $shipment->trackingEvents,
                'active_exceptions'  => $shipment->exceptions,
            ],
            'eta_evaluation' => $eta,
        ], 200);
    }
}
