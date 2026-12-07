<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreExceptionRequest;
use App\Http\Requests\UpdateExceptionRequest;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\ExceptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class ExceptionController extends Controller
{
    public function __construct(
        private readonly ExceptionService $exceptionService
    ) {
    }

    public function index(Shipment $shipment): JsonResponse
    {
        Gate::authorize('view', $shipment);

        $exceptions = $shipment->exceptions()
            ->with(['reporter:id,name,role', 'resolver:id,name,role'])
            ->get();

        return response()->json([
            'shipment_id' => $shipment->id,
            'shipment_number' => $shipment->shipment_number,
            'data' => $exceptions,
        ], 200);
    }

    public function store(StoreExceptionRequest $request, Shipment $shipment): JsonResponse
    {
        Gate::authorize('manageExceptions', $shipment);

        $exception = $this->exceptionService->report($shipment, $request->validated(), $request->user());

        return response()->json([
            'message' => 'Shipment exception reported successfully.',
            'data' => $exception,
        ], 201);
    }

    public function update(UpdateExceptionRequest $request, ShipmentException $shipmentException): JsonResponse
    {
        Gate::authorize('manageExceptions', $shipmentException->shipment);

        $updated = $this->exceptionService->updateStatus($shipmentException, $request->validated(), $request->user());

        return response()->json([
            'message' => 'Shipment exception updated successfully.',
            'data' => $updated,
        ], 200);
    }
}
