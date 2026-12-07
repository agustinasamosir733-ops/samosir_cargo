<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCarrierRequest;
use App\Models\Carrier;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;class CarrierController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $query = Carrier::query()->withCount('shipments');

        if ($request->filled('mode')) {
            $query->where('mode', $request->string('mode'));
        }

        if ($request->filled('search')) {
            $term = trim((string) $request->input('search'));
            $query->where(function ($q) use ($term): void {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('code', 'like', "%{$term}%");
            });
        }

        if ($request->boolean('active_only', false)) {
            $query->where('is_active', true);
        }

        return response()->json(
            $query->orderBy('name')->paginate((int) $request->integer('per_page', 15)),
            200
        );
    }

    public function store(StoreCarrierRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['code'] = strtoupper(trim($data['code']));
        $data['is_active'] = $data['is_active'] ?? true;

        $carrier = Carrier::create($data);

        $this->auditLogService->log(
            $request->user(),
            'CARRIER_CREATED',
            'Carrier',
            $carrier->id,
            null,
            $carrier->only(['name', 'code', 'mode']),
            $request
        );

        return response()->json([
            'message' => 'Carrier created successfully.',
            'data' => $carrier,
        ], 201);
    }

    public function show(Carrier $carrier): JsonResponse
    {
        $carrier->loadCount('shipments');

        return response()->json(['data' => $carrier], 200);
    }

    public function update(Request $request, Carrier $carrier): JsonResponse
    {
        $data = $request->validate([
            'name'                  => ['sometimes', 'required', 'string', 'max:255'],
            'code'                  => ['sometimes', 'required', 'string', 'max:10', 'unique:carriers,code,' . $carrier->id],
            'mode'                  => ['sometimes', 'required', 'in:SEA,AIR,LAND,MULTIMODAL'],
            'contact_email'         => ['nullable', 'email', 'max:255'],
            'contact_phone'         => ['nullable', 'string', 'max:30'],
            'tracking_url_template' => ['nullable', 'string', 'max:500'],
            'is_active'             => ['boolean'],
        ]);

        if (isset($data['code'])) {
            $data['code'] = strtoupper(trim($data['code']));
        }

        $old = $carrier->only(['name', 'code', 'mode', 'is_active']);
        $carrier->update($data);

        $this->auditLogService->log(
            $request->user(),
            'CARRIER_UPDATED',
            'Carrier',
            $carrier->id,
            $old,
            $carrier->fresh()->only(['name', 'code', 'mode', 'is_active']),
            $request
        );

        return response()->json([
            'message' => 'Carrier updated successfully.',
            'data'    => $carrier->fresh(),
        ], 200);
    }

    public function destroy(Request $request, Carrier $carrier): JsonResponse
    {
        if ($carrier->shipments()->exists()) {
            return response()->json([
                'message' => 'Cannot delete carrier with associated shipments.',
            ], 422);
        }

        $snapshot = $carrier->only(['name', 'code', 'mode']);
        $carrierId = $carrier->id;
        $carrier->delete();

        $this->auditLogService->log(
            $request->user(),
            'CARRIER_DELETED',
            'Carrier',
            $carrierId,
            $snapshot,
            null,
            $request
        );

        return response()->json(['message' => 'Carrier deleted successfully.'], 200);
    }
}
