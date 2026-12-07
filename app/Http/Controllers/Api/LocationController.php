<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLocationRequest;
use App\Models\Location;
use App\Services\AuditLogService;
use App\Services\ExternalIntegrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly ExternalIntegrationService $externalService
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $query = Location::query();

        if ($request->filled('type')) {
            $query->where('type', $request->string('type'));
        }

        if ($request->filled('search')) {
            $term = trim((string) $request->input('search'));
            $query->where(function ($q) use ($term): void {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('code', 'like', "%{$term}%")
                    ->orWhere('city', 'like', "%{$term}%")
                    ->orWhere('country', 'like', "%{$term}%");
            });
        }

        return response()->json(
            $query->orderBy('name')->paginate((int) $request->integer('per_page', 20)),
            200
        );
    }

    public function store(StoreLocationRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['code'] = strtoupper(trim($data['code']));
        $data['country_code'] = strtoupper(trim($data['country_code']));
        $data['is_active'] = $data['is_active'] ?? true;

        $location = Location::create($data);

        $this->auditLogService->log(
            $request->user(),
            'LOCATION_CREATED',
            'Location',
            $location->id,
            null,
            $location->only(['name', 'code', 'city', 'country', 'latitude', 'longitude']),
            $request
        );

        return response()->json([
            'message' => 'Location created successfully.',
            'data' => $location,
        ], 201);
    }

    public function geocode(Request $request): JsonResponse
    {
        $q = (string) $request->input('q', '');
        $result = $this->externalService->geocode($q);

        return response()->json($result, $result['success'] ? 200 : 422);
    }

    public function weather(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'latitude'  => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $result = $this->externalService->getWeather(
            (float) $validated['latitude'],
            (float) $validated['longitude']
        );

        return response()->json($result, 200);
    }

    public function show(Location $location): JsonResponse
    {
        $location->loadCount(['originShipments', 'destinationShipments']);

        return response()->json(['data' => $location], 200);
    }

    public function update(Request $request, Location $location): JsonResponse
    {
        $data = $request->validate([
            'name'         => ['sometimes', 'required', 'string', 'max:255'],
            'code'         => ['sometimes', 'required', 'string', 'max:10', 'unique:locations,code,' . $location->id],
            'type'         => ['sometimes', 'required', 'in:PORT,AIRPORT,WAREHOUSE,HUB,CITY'],
            'city'         => ['nullable', 'string', 'max:100'],
            'country'      => ['nullable', 'string', 'max:100'],
            'country_code' => ['nullable', 'string', 'size:2'],
            'latitude'     => ['nullable', 'numeric', 'between:-90,90'],
            'longitude'    => ['nullable', 'numeric', 'between:-180,180'],
            'timezone'     => ['nullable', 'string', 'max:50'],
            'is_active'    => ['boolean'],
        ]);

        if (isset($data['code'])) {
            $data['code'] = strtoupper(trim($data['code']));
        }
        if (isset($data['country_code'])) {
            $data['country_code'] = strtoupper(trim($data['country_code']));
        }

        $old = $location->only(['name', 'code', 'city', 'country', 'latitude', 'longitude']);
        $location->update($data);

        $this->auditLogService->log(
            $request->user(),
            'LOCATION_UPDATED',
            'Location',
            $location->id,
            $old,
            $location->fresh()->only(['name', 'code', 'city', 'country', 'latitude', 'longitude']),
            $request
        );

        return response()->json([
            'message' => 'Location updated successfully.',
            'data'    => $location->fresh(),
        ], 200);
    }

    public function destroy(Request $request, Location $location): JsonResponse
    {
        if ($location->originShipments()->exists() || $location->destinationShipments()->exists()) {
            return response()->json([
                'message' => 'Cannot delete location with associated shipments.',
            ], 422);
        }

        $snapshot  = $location->only(['name', 'code', 'city', 'country']);
        $locationId = $location->id;
        $location->delete();

        $this->auditLogService->log(
            $request->user(),
            'LOCATION_DELETED',
            'Location',
            $locationId,
            $snapshot,
            null,
            $request
        );

        return response()->json(['message' => 'Location deleted successfully.'], 200);
    }
}
