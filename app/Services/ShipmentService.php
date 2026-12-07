<?php

namespace App\Services;

use App\Models\Location;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\ShipmentItem;
use App\Models\TrackingEvent;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ShipmentService
{
    public function __construct(
        private readonly EtaService $etaService,
        private readonly AuditLogService $auditLogService
    ) {
    }

    /**
     * Filter, sort, and paginate shipments with backend role scoping.
     *
     * @param array<string, mixed> $filters
     */
    public function listForUser(User $user, array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $query = Shipment::query()
            ->with(['customer', 'carrier', 'originLocation', 'destinationLocation', 'latestTrackingEvent'])
            ->withCount('openExceptions');

        if ($user->isCustomer()) {
            $query->where('customer_id', $user->id);
        }

        if (! empty($filters['search'])) {
            $term = trim((string) $filters['search']);
            $query->where(function ($q) use ($term): void {
                $q->where('shipment_number', 'like', "%{$term}%")
                    ->orWhere('reference_number', 'like', "%{$term}%")
                    ->orWhere('cargo_type', 'like', "%{$term}%")
                    ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'like', "%{$term}%")->orWhere('company_name', 'like', "%{$term}%"));
            });
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['carrier_id'])) {
            $query->where('carrier_id', (int) $filters['carrier_id']);
        }

        if (! empty($filters['origin_location_id'])) {
            $query->where('origin_location_id', (int) $filters['origin_location_id']);
        }

        if (! empty($filters['destination_location_id'])) {
            $query->where('destination_location_id', (int) $filters['destination_location_id']);
        }

        if (isset($filters['is_delayed']) && $filters['is_delayed'] !== '' && $filters['is_delayed'] !== null) {
            $delayed = filter_var($filters['is_delayed'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($delayed !== null) {
                $query->where('is_delayed', $delayed);
            }
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('expected_arrival', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('expected_arrival', '<=', $filters['date_to']);
        }

        $allowedSorts = [
            'shipment_number',
            'expected_departure',
            'expected_arrival',
            'estimated_arrival',
            'status',
            'total_weight',
            'delay_hours',
            'created_at',
        ];

        $sortBy = in_array($filters['sort_by'] ?? '', $allowedSorts, true) ? $filters['sort_by'] : 'created_at';
        $sortDir = strtolower((string) ($filters['sort_dir'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';

        $query->orderBy($sortBy, $sortDir);

        return $query->paginate(max(1, min(100, $perPage)))->withQueryString();
    }

    /**
     * Create a new shipment, optional items, initial tracking event, notification, and audit log.
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data, User $actor): Shipment
    {
        return DB::transaction(function () use ($data, $actor): Shipment {
            $shipmentNumber = ! empty($data['shipment_number'])
                ? strtoupper(trim((string) $data['shipment_number']))
                : $this->generateShipmentNumber();

            $expectedArrival = Carbon::parse($data['expected_arrival']);
            $estimatedArrival = ! empty($data['estimated_arrival'])
                ? Carbon::parse($data['estimated_arrival'])
                : $expectedArrival->copy();

            $shipment = Shipment::create([
                'shipment_number' => $shipmentNumber,
                'reference_number' => $data['reference_number'] ?? null,
                'customer_id' => $data['customer_id'],
                'carrier_id' => $data['carrier_id'],
                'origin_location_id' => $data['origin_location_id'],
                'destination_location_id' => $data['destination_location_id'],
                'created_by' => $actor->id,
                'cargo_type' => $data['cargo_type'],
                'total_weight' => $data['total_weight'],
                'total_volume' => $data['total_volume'],
                'expected_departure' => ! empty($data['expected_departure']) ? Carbon::parse($data['expected_departure']) : null,
                'expected_arrival' => $expectedArrival,
                'estimated_arrival' => $estimatedArrival,
                'status' => Shipment::STATUS_CREATED,
                'delay_reason' => $data['delay_reason'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            if (! empty($data['items']) && is_array($data['items'])) {
                foreach ($data['items'] as $item) {
                    if (empty($item['name'])) {
                        continue;
                    }
                    ShipmentItem::create([
                        'shipment_id' => $shipment->id,
                        'sku' => $item['sku'] ?? null,
                        'name' => $item['name'],
                        'description' => $item['description'] ?? null,
                        'quantity' => (int) ($item['quantity'] ?? 1),
                        'unit' => $item['unit'] ?? 'PCS',
                        'weight' => (float) ($item['weight'] ?? 0),
                        'volume' => (float) ($item['volume'] ?? 0),
                        'declared_value' => isset($item['declared_value']) ? (float) $item['declared_value'] : null,
                        'hs_code' => $item['hs_code'] ?? null,
                    ]);
                }
            }

            $this->etaService->applyEvaluation($shipment, $estimatedArrival, $data['delay_reason'] ?? null);

            $origin = Location::find($shipment->origin_location_id);
            TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'location_id' => $origin?->id,
                'recorded_by' => $actor->id,
                'event_type' => TrackingEvent::TYPE_STATUS_UPDATE,
                'status' => Shipment::STATUS_CREATED,
                'location_name' => $origin ? "{$origin->name} ({$origin->city})" : 'Origin Facility',
                'latitude' => $origin?->latitude,
                'longitude' => $origin?->longitude,
                'description' => 'Shipment order registered in SAMOSIR CARGO.',
                'event_time' => now(),
            ]);

            Notification::create([
                'user_id' => $shipment->customer_id,
                'shipment_id' => $shipment->id,
                'type' => 'SHIPMENT_CREATED',
                'title' => "New Shipment {$shipment->shipment_number} Created",
                'message' => "Your shipment {$shipment->shipment_number} ({$shipment->cargo_type}) has been created and scheduled for dispatch.",
                'data' => ['shipment_number' => $shipment->shipment_number, 'status' => $shipment->status],
            ]);

            $this->auditLogService->log(
                $actor,
                'SHIPMENT_CREATED',
                'Shipment',
                $shipment->id,
                null,
                $shipment->only(['shipment_number', 'customer_id', 'carrier_id', 'status', 'expected_arrival'])
            );

            return $shipment->fresh(['customer', 'carrier', 'originLocation', 'destinationLocation', 'items', 'trackingEvents']);
        });
    }

    /**
     * Update shipment details (status lifecycle transitions must happen via TrackingService).
     *
     * @param array<string, mixed> $data
     */
    public function update(Shipment $shipment, array $data, User $actor): Shipment
    {
        if (isset($data['status']) && $data['status'] !== $shipment->status) {
            throw ValidationException::withMessages([
                'status' => ['Shipment status transitions must be recorded through the tracking timeline to preserve audit history.'],
            ]);
        }

        return DB::transaction(function () use ($shipment, $data, $actor): Shipment {
            $oldValues = $shipment->only([
                'reference_number',
                'customer_id',
                'carrier_id',
                'origin_location_id',
                'destination_location_id',
                'cargo_type',
                'total_weight',
                'total_volume',
                'expected_departure',
                'expected_arrival',
                'estimated_arrival',
                'notes',
            ]);

            $fillable = [
                'reference_number',
                'customer_id',
                'carrier_id',
                'origin_location_id',
                'destination_location_id',
                'cargo_type',
                'total_weight',
                'total_volume',
                'expected_departure',
                'expected_arrival',
                'estimated_arrival',
                'delay_reason',
                'notes',
            ];

            foreach ($fillable as $field) {
                if (array_key_exists($field, $data)) {
                    $shipment->{$field} = $data[$field];
                }
            }

            $shipment->save();

            if (array_key_exists('items', $data) && is_array($data['items'])) {
                $shipment->items()->delete();
                foreach ($data['items'] as $item) {
                    if (empty($item['name'])) {
                        continue;
                    }
                    ShipmentItem::create([
                        'shipment_id' => $shipment->id,
                        'sku' => $item['sku'] ?? null,
                        'name' => $item['name'],
                        'description' => $item['description'] ?? null,
                        'quantity' => (int) ($item['quantity'] ?? 1),
                        'unit' => $item['unit'] ?? 'PCS',
                        'weight' => (float) ($item['weight'] ?? 0),
                        'volume' => (float) ($item['volume'] ?? 0),
                        'declared_value' => isset($item['declared_value']) ? (float) $item['declared_value'] : null,
                        'hs_code' => $item['hs_code'] ?? null,
                    ]);
                }
            }

            $comparisonArrival = $shipment->estimated_arrival
                ? Carbon::parse($shipment->estimated_arrival)
                : Carbon::parse($shipment->expected_arrival);

            $this->etaService->applyEvaluation($shipment, $comparisonArrival, $data['delay_reason'] ?? $shipment->delay_reason);

            $this->auditLogService->log(
                $actor,
                'SHIPMENT_UPDATED',
                'Shipment',
                $shipment->id,
                $oldValues,
                $shipment->only(array_keys($oldValues))
            );

            return $shipment->fresh(['customer', 'carrier', 'originLocation', 'destinationLocation', 'items', 'trackingEvents', 'exceptions']);
        });
    }

    public function delete(Shipment $shipment, User $actor): void
    {
        if ($shipment->status === Shipment::STATUS_DELIVERED && ! $actor->isAdministrator()) {
            throw ValidationException::withMessages([
                'status' => ['Delivered shipments are terminal records and cannot be deleted by operators.'],
            ]);
        }

        DB::transaction(function () use ($shipment, $actor): void {
            $snapshot = $shipment->only(['shipment_number', 'status', 'customer_id', 'carrier_id']);
            $shipmentId = $shipment->id;

            $shipment->delete();

            $this->auditLogService->log(
                $actor,
                'SHIPMENT_DELETED',
                'Shipment',
                $shipmentId,
                $snapshot,
                null
            );
        });
    }

    public function generateShipmentNumber(): string
    {
        $year = now()->year;
        $prefix = "SC-{$year}-";
        $last = Shipment::query()
            ->where('shipment_number', 'like', "{$prefix}%")
            ->orderByDesc('id')
            ->value('shipment_number');

        $nextNum = 1;
        if ($last && preg_match('/-(\d+)$/', $last, $matches)) {
            $nextNum = ((int) $matches[1]) + 1;
        }

        do {
            $candidate = sprintf('%s%04d', $prefix, $nextNum);
            $nextNum++;
        } while (Shipment::query()->where('shipment_number', $candidate)->exists());

        return $candidate;
    }
}
