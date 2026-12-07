<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreShipmentRequest;
use App\Http\Requests\UpdateShipmentRequest;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use App\Services\EtaService;
use App\Services\ExternalIntegrationService;
use App\Services\ShipmentService;
use App\Services\TrackingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ShipmentController extends Controller
{
    public function __construct(
        private readonly ShipmentService $shipmentService,
        private readonly EtaService $etaService,
        private readonly ExternalIntegrationService $externalService,
        private readonly TrackingService $trackingService
    ) {
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Shipment::class);

        $filters = $request->only([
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
        ]);

        $shipments = $this->shipmentService->listForUser($request->user(), $filters, 10);

        return view('shipments.index', [
            'shipments' => $shipments,
            'filters' => $filters,
            'statuses' => Shipment::STATUSES,
            'carriers' => Carrier::orderBy('name')->get(),
            'locations' => Location::orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Shipment::class);

        return view('shipments.create', [
            'customers' => User::where('role', User::ROLE_CUSTOMER)->where('is_active', true)->orderBy('name')->get(),
            'carriers' => Carrier::where('is_active', true)->orderBy('name')->get(),
            'locations' => Location::where('is_active', true)->orderBy('name')->get(),
            'suggestedNumber' => $this->shipmentService->generateShipmentNumber(),
        ]);
    }

    public function store(StoreShipmentRequest $request): RedirectResponse
    {
        Gate::authorize('create', Shipment::class);

        $shipment = $this->shipmentService->create($request->validated(), $request->user());

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('success', "Shipment {$shipment->shipment_number} created successfully.");
    }

    public function show(Request $request, Shipment $shipment): View
    {
        Gate::authorize('view', $shipment);

        $shipment->load([
            'customer',
            'creator',
            'carrier',
            'originLocation',
            'destinationLocation',
            'items',
            'trackingEvents.hubLocation',
            'trackingEvents.recorder',
            'exceptions.reporter',
            'exceptions.resolver',
        ]);

        $etaEvaluation = $this->etaService->evaluate($shipment);

        $latestEventWithCoords = $shipment->trackingEvents
            ->filter(fn ($ev) => $ev->latitude !== null && $ev->longitude !== null)
            ->last();

        $weatherLat = $latestEventWithCoords?->latitude ?? $shipment->destinationLocation?->latitude;
        $weatherLon = $latestEventWithCoords?->longitude ?? $shipment->destinationLocation?->longitude;

        $weather = null;
        if ($request->boolean('check_weather') && $weatherLat !== null && $weatherLon !== null) {
            $weather = $this->externalService->getWeather((float) $weatherLat, (float) $weatherLon);
        }

        $allowedNextStatuses = config('cargotrace.status_transitions.' . $shipment->status, []);

        return view('shipments.show', [
            'shipment' => $shipment,
            'liveState' => $this->trackingService->getLiveTrackingState($shipment),
            'etaEvaluation' => $etaEvaluation,
            'weather' => $weather,
            'locations' => Location::where('is_active', true)->orderBy('name')->get(),
            'allowedNextStatuses' => $allowedNextStatuses,
            'exceptionTypes' => config('cargotrace.exception_types'),
        ]);
    }

    public function edit(Shipment $shipment): View
    {
        Gate::authorize('update', $shipment);

        $shipment->load('items');

        return view('shipments.edit', [
            'shipment' => $shipment,
            'customers' => User::where('role', User::ROLE_CUSTOMER)->where('is_active', true)->orderBy('name')->get(),
            'carriers' => Carrier::where('is_active', true)->orderBy('name')->get(),
            'locations' => Location::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function update(UpdateShipmentRequest $request, Shipment $shipment): RedirectResponse
    {
        Gate::authorize('update', $shipment);

        $updated = $this->shipmentService->update($shipment, $request->validated(), $request->user());

        return redirect()
            ->route('shipments.show', $updated)
            ->with('success', "Shipment {$updated->shipment_number} updated successfully.");
    }

    public function destroy(Request $request, Shipment $shipment): RedirectResponse
    {
        Gate::authorize('delete', $shipment);

        $number = $shipment->shipment_number;
        $this->shipmentService->delete($shipment, $request->user());

        return redirect()
            ->route('shipments.index')
            ->with('success', "Shipment {$number} has been deleted.");
    }
}
