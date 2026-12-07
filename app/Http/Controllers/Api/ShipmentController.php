<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreShipmentRequest;
use App\Http\Requests\UpdateShipmentRequest;
use App\Models\Shipment;
use App\Services\EtaService;
use App\Services\ShipmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ShipmentController extends Controller
{
    public function __construct(
        private readonly ShipmentService $shipmentService,
        private readonly EtaService $etaService
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Shipment::class);

        $shipments = $this->shipmentService->listForUser(
            $request->user(),
            $request->only([
                'search',
                'status',
                'carrier_id',
                'origin_location_id',
                'destination_location_id',
                'is_delayed',
                'date_from',
                'date_to',
                'sort_by',
                'sort_dir',
            ]),
            (int) $request->integer('per_page', 10)
        );

        return response()->json($shipments, 200);
    }

    public function store(StoreShipmentRequest $request): JsonResponse
    {
        Gate::authorize('create', Shipment::class);

        $shipment = $this->shipmentService->create($request->validated(), $request->user());

        return response()->json([
            'message' => 'Shipment created successfully.',
            'data' => $shipment,
            'eta_evaluation' => $this->etaService->evaluate($shipment),
        ], 201);
    }

    public function show(Shipment $shipment): JsonResponse
    {
        Gate::authorize('view', $shipment);

        $shipment->load([
            'customer:id,name,email,company_name,phone',
            'carrier',
            'originLocation',
            'destinationLocation',
            'items',
            'trackingEvents.hubLocation',
            'trackingEvents.recorder:id,name,role',
            'exceptions.reporter:id,name',
            'exceptions.resolver:id,name',
        ]);

        return response()->json([
            'data' => $shipment,
            'eta_evaluation' => $this->etaService->evaluate($shipment),
        ], 200);
    }

    public function update(UpdateShipmentRequest $request, Shipment $shipment): JsonResponse
    {
        Gate::authorize('update', $shipment);

        $updated = $this->shipmentService->update($shipment, $request->validated(), $request->user());

        return response()->json([
            'message' => 'Shipment updated successfully.',
            'data' => $updated,
            'eta_evaluation' => $this->etaService->evaluate($updated),
        ], 200);
    }

    public function destroy(Request $request, Shipment $shipment): JsonResponse
    {
        Gate::authorize('delete', $shipment);

        $this->shipmentService->delete($shipment, $request->user());

        return response()->json([
            'message' => 'Shipment deleted successfully.',
        ], 200);
    }
}
