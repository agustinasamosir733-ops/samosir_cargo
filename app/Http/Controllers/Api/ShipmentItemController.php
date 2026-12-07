<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Models\ShipmentItem;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ShipmentItemController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService
    ) {
    }

    /** GET /api/shipments/{shipment}/items */
    public function index(Shipment $shipment): JsonResponse
    {
        Gate::authorize('view', $shipment);

        return response()->json([
            'data' => $shipment->items()->get(),
        ], 200);
    }

    /** POST /api/shipments/{shipment}/items */
    public function store(Request $request, Shipment $shipment): JsonResponse
    {
        Gate::authorize('update', $shipment);

        $data = $request->validate([
            'sku'            => ['nullable', 'string', 'max:100'],
            'name'           => ['required', 'string', 'max:255'],
            'description'    => ['nullable', 'string', 'max:1000'],
            'quantity'       => ['required', 'integer', 'min:1'],
            'unit'           => ['nullable', 'string', 'max:20'],
            'weight'         => ['nullable', 'numeric', 'min:0'],
            'volume'         => ['nullable', 'numeric', 'min:0'],
            'declared_value' => ['nullable', 'numeric', 'min:0'],
            'hs_code'        => ['nullable', 'string', 'max:20'],
        ]);

        $data['shipment_id'] = $shipment->id;
        $item = ShipmentItem::create($data);

        $this->auditLogService->log(
            $request->user(),
            'SHIPMENT_ITEM_ADDED',
            'ShipmentItem',
            $item->id,
            null,
            ['shipment_id' => $shipment->id, 'name' => $item->name, 'quantity' => $item->quantity],
            $request
        );

        return response()->json([
            'message' => 'Item added successfully.',
            'data'    => $item,
        ], 201);
    }

    /** GET /api/shipments/{shipment}/items/{item} */
    public function show(Shipment $shipment, ShipmentItem $item): JsonResponse
    {
        Gate::authorize('view', $shipment);

        if ($item->shipment_id !== $shipment->id) {
            return response()->json(['message' => 'Item does not belong to this shipment.'], 404);
        }

        return response()->json(['data' => $item], 200);
    }

    /** PUT/PATCH /api/shipments/{shipment}/items/{item} */
    public function update(Request $request, Shipment $shipment, ShipmentItem $item): JsonResponse
    {
        Gate::authorize('update', $shipment);

        if ($item->shipment_id !== $shipment->id) {
            return response()->json(['message' => 'Item does not belong to this shipment.'], 404);
        }

        $data = $request->validate([
            'sku'            => ['nullable', 'string', 'max:100'],
            'name'           => ['sometimes', 'required', 'string', 'max:255'],
            'description'    => ['nullable', 'string', 'max:1000'],
            'quantity'       => ['sometimes', 'required', 'integer', 'min:1'],
            'unit'           => ['nullable', 'string', 'max:20'],
            'weight'         => ['nullable', 'numeric', 'min:0'],
            'volume'         => ['nullable', 'numeric', 'min:0'],
            'declared_value' => ['nullable', 'numeric', 'min:0'],
            'hs_code'        => ['nullable', 'string', 'max:20'],
        ]);

        $old = $item->only(['name', 'quantity', 'weight', 'declared_value']);
        $item->update($data);

        $this->auditLogService->log(
            $request->user(),
            'SHIPMENT_ITEM_UPDATED',
            'ShipmentItem',
            $item->id,
            $old,
            $item->fresh()->only(['name', 'quantity', 'weight', 'declared_value']),
            $request
        );

        return response()->json([
            'message' => 'Item updated successfully.',
            'data'    => $item->fresh(),
        ], 200);
    }

    /** DELETE /api/shipments/{shipment}/items/{item} */
    public function destroy(Request $request, Shipment $shipment, ShipmentItem $item): JsonResponse
    {
        Gate::authorize('update', $shipment);

        if ($item->shipment_id !== $shipment->id) {
            return response()->json(['message' => 'Item does not belong to this shipment.'], 404);
        }

        $snapshot = $item->only(['name', 'quantity']);
        $itemId   = $item->id;
        $item->delete();

        $this->auditLogService->log(
            $request->user(),
            'SHIPMENT_ITEM_DELETED',
            'ShipmentItem',
            $itemId,
            $snapshot,
            null,
            $request
        );

        return response()->json(['message' => 'Item deleted successfully.'], 200);
    }
}
