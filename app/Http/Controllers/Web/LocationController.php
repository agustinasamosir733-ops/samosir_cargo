<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLocationRequest;
use App\Models\Location;
use App\Services\AuditLogService;
use App\Services\ExternalIntegrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LocationController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly ExternalIntegrationService $externalService
    ) {
    }

    public function index(Request $request): View
    {
        $query = Location::query();

        if ($request->filled('search')) {
            $term = trim((string) $request->input('search'));
            $query->where(function ($q) use ($term): void {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('code', 'like', "%{$term}%")
                    ->orWhere('city', 'like', "%{$term}%")
                    ->orWhere('country', 'like', "%{$term}%");
            });
        }

        if ($request->filled('type')) {
            $query->where('type', $request->string('type'));
        }

        return view('locations.index', [
            'locations' => $query->orderBy('name')->paginate(12)->withQueryString(),
            'allLocations' => Location::orderBy('name')->get(),
            'types' => [Location::TYPE_PORT, Location::TYPE_AIRPORT, Location::TYPE_WAREHOUSE, Location::TYPE_HUB, Location::TYPE_CITY],
        ]);
    }

    public function store(StoreLocationRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['code'] = strtoupper(trim($data['code']));
        $data['country_code'] = strtoupper(trim($data['country_code']));
        $data['is_active'] = $request->boolean('is_active', true);

        $location = Location::create($data);

        $this->auditLogService->log($request->user(), 'LOCATION_CREATED', 'Location', $location->id, null, $location->only(['name', 'code', 'city', 'country']), $request);

        return redirect()->route('locations.index')->with('success', "Location {$location->name} created.");
    }

    public function update(StoreLocationRequest $request, Location $location): RedirectResponse
    {
        $old = $location->only(['name', 'code', 'latitude', 'longitude', 'is_active']);
        $data = $request->validated();
        $data['code'] = strtoupper(trim($data['code']));
        $data['country_code'] = strtoupper(trim($data['country_code']));
        $data['is_active'] = $request->boolean('is_active');

        $location->update($data);

        $this->auditLogService->log($request->user(), 'LOCATION_UPDATED', 'Location', $location->id, $old, $location->only(['name', 'code', 'latitude', 'longitude', 'is_active']), $request);

        return redirect()->route('locations.index')->with('success', "Location {$location->name} updated.");
    }

    public function destroy(Request $request, Location $location): RedirectResponse
    {
        if ($location->originShipments()->exists() || $location->destinationShipments()->exists()) {
            return back()->withErrors(['location' => "Cannot delete {$location->name} because it is referenced by existing shipments."]);
        }

        $snapshot = $location->only(['name', 'code']);
        $id = $location->id;
        $location->delete();

        $this->auditLogService->log($request->user(), 'LOCATION_DELETED', 'Location', $id, $snapshot, null, $request);

        return redirect()->route('locations.index')->with('success', "Location {$snapshot['name']} deleted.");
    }

    public function geocode(Request $request): JsonResponse
    {
        $result = $this->externalService->geocode((string) $request->input('q', ''));

        return response()->json($result, $result['success'] ? 200 : 422);
    }
}
