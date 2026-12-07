<?php

namespace App\Services;

use App\Models\Location;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TrackingService
{
    public function __construct(
        private readonly EtaService $etaService,
        private readonly AuditLogService $auditLogService
    ) {
    }

    /**
     * Validate whether a status transition conforms to the configured shipment lifecycle.
     */
    public function assertValidTransition(string $currentStatus, string $targetStatus): void
    {
        if ($currentStatus === $targetStatus) {
            if ($currentStatus === Shipment::STATUS_DELIVERED) {
                throw ValidationException::withMessages([
                    'status' => ['Shipment is already in terminal DELIVERED status and cannot accept further status changes.'],
                ]);
            }

            return;
        }

        if ($currentStatus === Shipment::STATUS_DELIVERED) {
            throw ValidationException::withMessages([
                'status' => ['DELIVERED is a terminal status and cannot transition back or to another status.'],
            ]);
        }

        $allowedMap = config('cargotrace.status_transitions', [
            Shipment::STATUS_CREATED => [Shipment::STATUS_BOOKED],
            Shipment::STATUS_BOOKED => [Shipment::STATUS_PICKED_UP],
            Shipment::STATUS_PICKED_UP => [Shipment::STATUS_IN_TRANSIT],
            Shipment::STATUS_IN_TRANSIT => [Shipment::STATUS_DELIVERED],
            Shipment::STATUS_DELIVERED => [],
        ]);

        $allowedNext = $allowedMap[$currentStatus] ?? [];

        if (! in_array($targetStatus, $allowedNext, true)) {
            $allowedText = empty($allowedNext) ? 'none (terminal)' : implode(', ', $allowedNext);
            throw ValidationException::withMessages([
                'status' => ["Invalid status transition from {$currentStatus} to {$targetStatus}. Allowed next status: {$allowedText}."],
            ]);
        }
    }

    /**
     * Append a historical tracking event without overwriting existing tracking history.
     *
     * @param array<string, mixed> $data
     */
    public function addEvent(Shipment $shipment, array $data, User $actor): TrackingEvent
    {
        $targetStatus = $data['status'] ?? $shipment->status;
        $eventTime = ! empty($data['event_time']) ? Carbon::parse($data['event_time']) : now();

        if ($shipment->status === Shipment::STATUS_DELIVERED && ($data['event_type'] ?? '') !== TrackingEvent::TYPE_EXCEPTION) {
            throw ValidationException::withMessages([
                'status' => ['Shipment is already DELIVERED (terminal status). New lifecycle updates are not permitted.'],
            ]);
        }

        $this->assertValidTransition($shipment->status, $targetStatus);

        $latestEvent = $shipment->trackingEvents()->latest('event_time')->latest('id')->first();
        if ($latestEvent && $eventTime->lt($latestEvent->event_time)) {
            throw ValidationException::withMessages([
                'event_time' => [
                    'Tracking event time cannot be earlier than the latest recorded event (' . $latestEvent->event_time->format('Y-m-d H:i') . ').',
                ],
            ]);
        }

        return DB::transaction(function () use ($shipment, $data, $actor, $targetStatus, $eventTime): TrackingEvent {
            $location = ! empty($data['location_id']) ? Location::find($data['location_id']) : null;
            $locationName = trim((string) ($data['location_name'] ?? $data['location'] ?? ''));

            if ($locationName === '' && $location) {
                $locationName = "{$location->name} ({$location->city})";
            }

            $latitude = isset($data['latitude']) && $data['latitude'] !== '' && $data['latitude'] !== null
                ? (float) $data['latitude']
                : $location?->latitude;

            $longitude = isset($data['longitude']) && $data['longitude'] !== '' && $data['longitude'] !== null
                ? (float) $data['longitude']
                : $location?->longitude;

            $isSimulation = (bool) ($data['is_simulation'] ?? false);
            $source = $data['tracking_source']
                ?? ($isSimulation ? TrackingEvent::SOURCE_SIMULATION : TrackingEvent::SOURCE_MANUAL);

            $resolvedLocation = $locationName !== '' ? $locationName : 'Transit Checkpoint';

            $event = TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'location_id' => $location?->id,
                'recorded_by' => $actor->id,
                'created_by' => $actor->id,
                'event_type' => $data['event_type'] ?? TrackingEvent::TYPE_STATUS_UPDATE,
                'tracking_source' => $source,
                'is_simulation' => $isSimulation,
                'status' => $targetStatus,
                'location_name' => $resolvedLocation,
                'location' => $resolvedLocation,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'speed_kmh' => isset($data['speed_kmh']) && $data['speed_kmh'] !== '' ? (float) $data['speed_kmh'] : null,
                'heading' => isset($data['heading']) && $data['heading'] !== '' ? (float) $data['heading'] : null,
                'description' => $data['description'],
                'event_time' => $eventTime,
            ]);

            $oldStatus = $shipment->status;
            $shipment->status = $targetStatus;

            if ($targetStatus === Shipment::STATUS_IN_TRANSIT && $shipment->actual_departure === null) {
                $shipment->actual_departure = $eventTime;
            }

            if ($targetStatus === Shipment::STATUS_DELIVERED) {
                $shipment->actual_arrival = $eventTime;
                $shipment->estimated_arrival = $eventTime;
            } elseif (! empty($data['estimated_arrival'])) {
                $shipment->estimated_arrival = Carbon::parse($data['estimated_arrival']);
            }

            $shipment->save();

            $comparisonArrival = $shipment->actual_arrival ?? $shipment->estimated_arrival ?? $shipment->expected_arrival;
            $this->etaService->applyEvaluation(
                $shipment,
                $comparisonArrival ? Carbon::parse($comparisonArrival) : null,
                $data['delay_reason'] ?? $shipment->delay_reason
            );

            $statusChanged = $oldStatus !== $targetStatus;
            if ($statusChanged || ! $isSimulation) {
                Notification::create([
                    'user_id' => $shipment->customer_id,
                    'shipment_id' => $shipment->id,
                    'type' => $statusChanged ? 'STATUS_UPDATED' : 'TRACKING_UPDATED',
                    'title' => $statusChanged
                        ? "Shipment {$shipment->shipment_number} is now {$targetStatus}"
                        : "New Tracking Update for {$shipment->shipment_number}",
                    'message' => "{$event->location_name}: {$event->description}",
                    'data' => [
                        'shipment_number' => $shipment->shipment_number,
                        'old_status' => $oldStatus,
                        'new_status' => $targetStatus,
                        'location' => $event->location_name,
                        'tracking_source' => $source,
                    ],
                ]);
            }

            $auditAction = match ($source) {
                TrackingEvent::SOURCE_GPS_REALTIME => 'LIVE_GPS_RECORDED',
                TrackingEvent::SOURCE_SIMULATION => 'SIMULATION_TRACKING_STEP',
                default => $statusChanged ? 'SHIPMENT_STATUS_TRANSITION' : 'TRACKING_EVENT_ADDED',
            };

            $this->auditLogService->log(
                $actor,
                $auditAction,
                'Shipment',
                $shipment->id,
                ['status' => $oldStatus],
                [
                    'status' => $targetStatus,
                    'event_id' => $event->id,
                    'location' => $event->location_name,
                    'latitude' => $event->latitude,
                    'longitude' => $event->longitude,
                    'tracking_source' => $source,
                ]
            );

            return $event->fresh(['hubLocation', 'recorder', 'creator']);
        });
    }

    /**
     * Mode A: Record actual GPS device / vehicle API coordinates without fabricating coordinates.
     *
     * @param array<string, mixed> $data
     */
    public function recordGpsPosition(Shipment $shipment, array $data, User $actor): TrackingEvent
    {
        $lat = round((float) $data['latitude'], 7);
        $lng = round((float) $data['longitude'], 7);
        $locationLabel = trim((string) ($data['location'] ?? $data['location_name'] ?? ''));

        if ($locationLabel === '') {
            $locationLabel = sprintf('GPS Position (%.4f, %.4f)', $lat, $lng);
        }

        $targetStatus = $data['status'] ?? $shipment->status;
        $description = trim((string) ($data['description'] ?? ''));
        if ($description === '') {
            $description = sprintf('Live GPS coordinate update received at %.5f, %.5f.', $lat, $lng);
        }

        return $this->addEvent($shipment, [
            'event_type' => TrackingEvent::TYPE_GPS_PING,
            'tracking_source' => TrackingEvent::SOURCE_GPS_REALTIME,
            'is_simulation' => false,
            'status' => $targetStatus,
            'location_name' => $locationLabel,
            'location' => $locationLabel,
            'latitude' => $lat,
            'longitude' => $lng,
            'speed_kmh' => $data['speed_kmh'] ?? null,
            'heading' => $data['heading'] ?? null,
            'description' => $description,
            'event_time' => $data['event_time'] ?? now(),
        ], $actor);
    }

    /**
     * Mode B: Demo simulation step along the origin -> destination corridor, explicitly labeled SIMULATION.
     *
     * @param array<string, mixed> $data
     */
    public function simulateStep(Shipment $shipment, array $data, User $actor): TrackingEvent
    {
        if ($shipment->status === Shipment::STATUS_DELIVERED) {
            throw ValidationException::withMessages([
                'status' => ['Shipment is already DELIVERED. Simulation cannot move a delivered shipment.'],
            ]);
        }

        $shipment->loadMissing(['originLocation', 'destinationLocation', 'carrier', 'trackingEvents']);
        $origin = $shipment->originLocation;
        $destination = $shipment->destinationLocation;

        if (! $origin || ! $destination) {
            throw ValidationException::withMessages([
                'shipment' => ['Origin and destination coordinates are required for route simulation.'],
            ]);
        }

        $eventTime = now();
        $latestEvent = $shipment->trackingEvents->last();
        if ($latestEvent && $eventTime->lte($latestEvent->event_time)) {
            $eventTime = $latestEvent->event_time->copy()->addSeconds(5);
        }

        $completeDelivery = (bool) ($data['complete_delivery'] ?? false);

        if ($shipment->status === Shipment::STATUS_CREATED) {
            return $this->addEvent($shipment, [
                'event_type' => TrackingEvent::TYPE_STATUS_UPDATE,
                'tracking_source' => TrackingEvent::SOURCE_SIMULATION,
                'is_simulation' => true,
                'status' => Shipment::STATUS_BOOKED,
                'location_id' => $origin->id,
                'location_name' => "{$origin->name} ({$origin->city})",
                'latitude' => $origin->latitude,
                'longitude' => $origin->longitude,
                'speed_kmh' => 0,
                'heading' => $this->calculateBearing($origin->latitude, $origin->longitude, $destination->latitude, $destination->longitude),
                'description' => '[SIMULATION] Demo booking confirmed at origin terminal (not actual GPS).',
                'event_time' => $eventTime,
            ], $actor);
        }

        if ($shipment->status === Shipment::STATUS_BOOKED) {
            return $this->addEvent($shipment, [
                'event_type' => TrackingEvent::TYPE_STATUS_UPDATE,
                'tracking_source' => TrackingEvent::SOURCE_SIMULATION,
                'is_simulation' => true,
                'status' => Shipment::STATUS_PICKED_UP,
                'location_id' => $origin->id,
                'location_name' => "{$origin->name} ({$origin->city})",
                'latitude' => $origin->latitude,
                'longitude' => $origin->longitude,
                'speed_kmh' => 15,
                'heading' => $this->calculateBearing($origin->latitude, $origin->longitude, $destination->latitude, $destination->longitude),
                'description' => '[SIMULATION] Demo cargo picked up and staged for departure (not actual GPS).',
                'event_time' => $eventTime,
            ], $actor);
        }

        $origLat = (float) $origin->latitude;
        $origLng = (float) $origin->longitude;
        $destLat = (float) $destination->latitude;
        $destLng = (float) $destination->longitude;

        $currentLat = $latestEvent?->latitude !== null ? (float) $latestEvent->latitude : $origLat;
        $currentLng = $latestEvent?->longitude !== null ? (float) $latestEvent->longitude : $origLng;

        if ($shipment->status === Shipment::STATUS_PICKED_UP) {
            $nextProgress = 0.08;
            $targetStatus = Shipment::STATUS_IN_TRANSIT;
            $eventType = TrackingEvent::TYPE_DEPARTED;
        } else {
            $currentProgress = $this->estimateRouteProgress($origLat, $origLng, $destLat, $destLng, $currentLat, $currentLng);
            if (! empty($data['progress_percent'])) {
                $nextProgress = min(1.0, max(0.05, ((float) $data['progress_percent']) / 100));
            } else {
                $nextProgress = $completeDelivery
                    ? 1.0
                    : min(0.96, max($currentProgress + 0.12, 0.12));
            }

            if ($nextProgress >= 0.999 && $completeDelivery) {
                $nextProgress = 1.0;
                $targetStatus = Shipment::STATUS_DELIVERED;
                $eventType = TrackingEvent::TYPE_DELIVERED;
            } else {
                $targetStatus = Shipment::STATUS_IN_TRANSIT;
                $eventType = TrackingEvent::TYPE_IN_TRANSIT;
            }
        }

        $nextLat = round($origLat + ($destLat - $origLat) * $nextProgress, 6);
        $nextLng = round($origLng + ($destLng - $origLng) * $nextProgress, 6);
        $heading = $this->calculateBearing($currentLat, $currentLng, $nextLat, $nextLng);

        $speed = match ($shipment->carrier?->mode) {
            'AIR' => 780.0,
            'LAND' => 68.0,
            default => 36.0,
        };

        $percentText = (int) round($nextProgress * 100);
        $locationLabel = $targetStatus === Shipment::STATUS_DELIVERED
            ? "{$destination->name} ({$destination->city})"
            : sprintf('Simulated Corridor Waypoint (%d%% to %s)', $percentText, $destination->city);

        $description = $targetStatus === Shipment::STATUS_DELIVERED
            ? "[SIMULATION] Demo arrival completed at {$destination->name} ({$destination->city}). Not actual GPS."
            : "[SIMULATION] Demo vehicle movement at {$percentText}% route progress toward {$destination->city}. Not actual GPS.";

        return $this->addEvent($shipment, [
            'event_type' => $eventType,
            'tracking_source' => TrackingEvent::SOURCE_SIMULATION,
            'is_simulation' => true,
            'status' => $targetStatus,
            'location_id' => $targetStatus === Shipment::STATUS_DELIVERED ? $destination->id : null,
            'location_name' => $locationLabel,
            'latitude' => $nextLat,
            'longitude' => $nextLng,
            'speed_kmh' => $targetStatus === Shipment::STATUS_DELIVERED ? 0 : $speed,
            'heading' => $heading,
            'description' => $description,
            'event_time' => $eventTime,
        ], $actor);
    }

    /**
     * Build the full live tracking payload consumed by the 5-second Fetch API poller and API endpoints.
     *
     * @return array<string, mixed>
     */
    public function getLiveTrackingState(Shipment $shipment): array
    {
        $shipment->load([
            'customer:id,name,email,company_name',
            'carrier:id,name,code,mode',
            'originLocation',
            'destinationLocation',
            'trackingEvents.hubLocation',
            'trackingEvents.recorder:id,name,role',
            'trackingEvents.creator:id,name,role',
        ]);

        $events = $shipment->trackingEvents;
        $latestWithCoords = $events
            ->filter(fn (TrackingEvent $ev) => $ev->latitude !== null && $ev->longitude !== null)
            ->last();
        $latestEvent = $events->last();

        $origin = $shipment->originLocation;
        $destination = $shipment->destinationLocation;

        $currentLat = $latestWithCoords?->latitude ?? $origin?->latitude;
        $currentLng = $latestWithCoords?->longitude ?? $origin?->longitude;
        $currentLocation = $latestEvent?->location
            ?? $latestEvent?->location_name
            ?? ($origin ? "{$origin->name} ({$origin->city})" : 'Origin Pending');

        $currentSource = $latestWithCoords?->tracking_source ?? ($latestEvent?->tracking_source ?? 'ORIGIN_DEFAULT');
        $isSimulation = (bool) ($latestWithCoords?->is_simulation ?? $latestEvent?->is_simulation ?? false);

        $routeCoordinates = [];
        if ($origin && $origin->latitude !== null && $origin->longitude !== null) {
            $routeCoordinates[] = [
                'lat' => (float) $origin->latitude,
                'lng' => (float) $origin->longitude,
                'label' => $origin->name,
                'kind' => 'ORIGIN',
            ];
        }

        foreach ($events as $ev) {
            if ($ev->latitude !== null && $ev->longitude !== null) {
                $routeCoordinates[] = [
                    'lat' => (float) $ev->latitude,
                    'lng' => (float) $ev->longitude,
                    'label' => $ev->location ?? $ev->location_name,
                    'kind' => $ev->event_type,
                    'source' => $ev->tracking_source ?? TrackingEvent::SOURCE_MANUAL,
                ];
            }
        }

        $timeline = $events->map(fn (TrackingEvent $ev) => [
            'id' => $ev->id,
            'shipment_id' => $ev->shipment_id,
            'event_type' => $ev->event_type,
            'tracking_source' => $ev->tracking_source ?? TrackingEvent::SOURCE_MANUAL,
            'is_simulation' => (bool) $ev->is_simulation,
            'status' => $ev->status,
            'location' => $ev->location ?? $ev->location_name,
            'location_name' => $ev->location_name,
            'latitude' => $ev->latitude,
            'longitude' => $ev->longitude,
            'speed_kmh' => $ev->speed_kmh,
            'heading' => $ev->heading,
            'description' => $ev->description,
            'event_time' => $ev->event_time?->toIso8601String(),
            'event_time_formatted' => $ev->event_time?->format('d M Y H:i:s'),
            'created_by' => $ev->created_by ?? $ev->recorded_by,
            'created_by_name' => $ev->creator?->name ?? $ev->recorder?->name ?? 'System',
        ])->values();

        return [
            'shipment' => [
                'id' => $shipment->id,
                'shipment_number' => $shipment->shipment_number,
                'reference_number' => $shipment->reference_number,
                'status' => $shipment->status,
                'customer_name' => $shipment->customer?->name,
                'customer_company' => $shipment->customer?->company_name,
                'carrier_name' => $shipment->carrier?->name,
                'carrier_code' => $shipment->carrier?->code,
                'carrier_mode' => $shipment->carrier?->mode ?? 'SEA',
                'cargo_type' => $shipment->cargo_type,
                'expected_arrival' => $shipment->expected_arrival?->toIso8601String(),
                'estimated_arrival' => $shipment->estimated_arrival?->toIso8601String(),
                'is_delayed' => (bool) $shipment->is_delayed,
                'delay_hours' => (float) $shipment->delay_hours,
                'delay_severity' => $shipment->delay_severity,
            ],
            'origin' => $origin ? [
                'id' => $origin->id,
                'name' => $origin->name,
                'code' => $origin->code,
                'city' => $origin->city,
                'country' => $origin->country,
                'latitude' => (float) $origin->latitude,
                'longitude' => (float) $origin->longitude,
            ] : null,
            'destination' => $destination ? [
                'id' => $destination->id,
                'name' => $destination->name,
                'code' => $destination->code,
                'city' => $destination->city,
                'country' => $destination->country,
                'latitude' => (float) $destination->latitude,
                'longitude' => (float) $destination->longitude,
            ] : null,
            'current_position' => [
                'latitude' => $currentLat !== null ? (float) $currentLat : null,
                'longitude' => $currentLng !== null ? (float) $currentLng : null,
                'location' => $currentLocation,
                'status' => $shipment->status,
                'event_type' => $latestEvent?->event_type ?? 'CREATED',
                'tracking_source' => $currentSource,
                'is_simulation' => $isSimulation,
                'speed_kmh' => $latestWithCoords?->speed_kmh,
                'heading' => $latestWithCoords?->heading,
                'description' => $latestEvent?->description ?? 'Shipment awaiting initial checkpoint.',
                'event_time' => $latestEvent?->event_time?->toIso8601String(),
                'event_time_formatted' => $latestEvent?->event_time?->format('d M Y H:i:s') ?? '-',
                'recorded_by' => $latestEvent?->creator?->name ?? $latestEvent?->recorder?->name ?? 'System',
            ],
            'route_coordinates' => $routeCoordinates,
            'timeline' => $timeline,
            'allowed_next_statuses' => config('cargotrace.status_transitions.' . $shipment->status, []),
            'server_time' => now()->toIso8601String(),
            'server_time_formatted' => now()->format('d M Y H:i:s'),
        ];
    }

    private function estimateRouteProgress(
        float $origLat,
        float $origLng,
        float $destLat,
        float $destLng,
        float $currLat,
        float $currLng
    ): float {
        $totalDist = hypot($destLat - $origLat, $destLng - $origLng);
        if ($totalDist < 0.0001) {
            return 0.5;
        }

        $coveredDist = hypot($currLat - $origLat, $currLng - $origLng);

        return max(0.0, min(0.95, $coveredDist / $totalDist));
    }

    private function calculateBearing(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $lat1Rad = deg2rad($lat1);
        $lat2Rad = deg2rad($lat2);
        $dLng = deg2rad($lng2 - $lng1);

        $y = sin($dLng) * cos($lat2Rad);
        $x = cos($lat1Rad) * sin($lat2Rad) - sin($lat1Rad) * cos($lat2Rad) * cos($dLng);
        $bearing = rad2deg(atan2($y, $x));

        return round(fmod($bearing + 360.0, 360.0), 2);
    }
}
