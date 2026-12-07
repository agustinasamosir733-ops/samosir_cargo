<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExceptionService
{
    public function __construct(
        private readonly EtaService $etaService,
        private readonly AuditLogService $auditLogService
    ) {
    }

    /**
     * Report a shipment exception, log a timeline exception event, evaluate delay, and notify customer.
     *
     * @param array<string, mixed> $data
     */
    public function report(Shipment $shipment, array $data, User $actor): ShipmentException
    {
        return DB::transaction(function () use ($shipment, $data, $actor): ShipmentException {
            $detectedAt = ! empty($data['detected_at']) ? Carbon::parse($data['detected_at']) : now();
            $initialStatus = $data['status'] ?? ShipmentException::STATUS_OPEN;

            if ($initialStatus === ShipmentException::STATUS_RESOLVED) {
                throw ValidationException::withMessages([
                    'status' => ['Newly reported exceptions must start as OPEN or INVESTIGATING.'],
                ]);
            }

            $exception = ShipmentException::create([
                'shipment_id' => $shipment->id,
                'reported_by' => $actor->id,
                'type' => $data['type'],
                'severity' => $data['severity'] ?? ShipmentException::SEVERITY_MEDIUM,
                'status' => $initialStatus,
                'title' => $data['title'],
                'description' => $data['description'],
                'detected_at' => $detectedAt,
            ]);

            $latestLocation = $shipment->trackingEvents()->latest('event_time')->first();
            TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'location_id' => $latestLocation?->location_id,
                'recorded_by' => $actor->id,
                'event_type' => TrackingEvent::TYPE_EXCEPTION,
                'status' => $shipment->status,
                'location_name' => $data['location_name'] ?? $latestLocation?->location_name ?? 'Transit Checkpoint',
                'latitude' => $latestLocation?->latitude,
                'longitude' => $latestLocation?->longitude,
                'description' => "[{$exception->type} | {$exception->severity}] {$exception->title}: {$exception->description}",
                'event_time' => $detectedAt,
            ]);

            if (! empty($data['estimated_arrival'])) {
                $newEta = Carbon::parse($data['estimated_arrival']);
                $shipment->estimated_arrival = $newEta;
                $this->etaService->applyEvaluation($shipment, $newEta, $exception->title);
            }

            Notification::create([
                'user_id' => $shipment->customer_id,
                'shipment_id' => $shipment->id,
                'type' => 'EXCEPTION_ALERT',
                'title' => "Exception Reported on {$shipment->shipment_number}: {$exception->title}",
                'message' => "{$exception->type} ({$exception->severity}): {$exception->description}",
                'data' => [
                    'shipment_number' => $shipment->shipment_number,
                    'exception_id' => $exception->id,
                    'type' => $exception->type,
                    'severity' => $exception->severity,
                ],
            ]);

            $this->auditLogService->log(
                $actor,
                'EXCEPTION_REPORTED',
                'ShipmentException',
                $exception->id,
                null,
                $exception->only(['shipment_id', 'type', 'severity', 'status', 'title'])
            );

            return $exception->fresh(['shipment', 'reporter']);
        });
    }

    /**
     * Update exception status (OPEN -> INVESTIGATING -> RESOLVED) with timestamp tracking.
     *
     * @param array<string, mixed> $data
     */
    public function updateStatus(ShipmentException $exception, array $data, User $actor): ShipmentException
    {
        $newStatus = $data['status'] ?? $exception->status;
        $allowedTransitions = [
            ShipmentException::STATUS_OPEN => [ShipmentException::STATUS_OPEN, ShipmentException::STATUS_INVESTIGATING, ShipmentException::STATUS_RESOLVED],
            ShipmentException::STATUS_INVESTIGATING => [ShipmentException::STATUS_INVESTIGATING, ShipmentException::STATUS_RESOLVED],
            ShipmentException::STATUS_RESOLVED => [ShipmentException::STATUS_RESOLVED],
        ];

        if (! in_array($newStatus, $allowedTransitions[$exception->status] ?? [], true)) {
            throw ValidationException::withMessages([
                'status' => ["Cannot transition exception from {$exception->status} to {$newStatus}."],
            ]);
        }

        return DB::transaction(function () use ($exception, $data, $actor, $newStatus): ShipmentException {
            $oldValues = $exception->only(['status', 'severity', 'resolution_notes', 'resolved_at']);

            if (! empty($data['severity'])) {
                $exception->severity = $data['severity'];
            }

            if (array_key_exists('resolution_notes', $data)) {
                $exception->resolution_notes = $data['resolution_notes'];
            }

            $exception->status = $newStatus;

            if ($newStatus === ShipmentException::STATUS_RESOLVED && $exception->resolved_at === null) {
                $exception->resolved_at = ! empty($data['resolved_at']) ? Carbon::parse($data['resolved_at']) : now();
                $exception->resolved_by = $actor->id;
            }

            $exception->save();

            $shipment = $exception->shipment;
            if ($shipment) {
                Notification::create([
                    'user_id' => $shipment->customer_id,
                    'shipment_id' => $shipment->id,
                    'type' => 'EXCEPTION_UPDATED',
                    'title' => "Exception {$newStatus} on {$shipment->shipment_number}",
                    'message' => "{$exception->title} is now {$newStatus}." . ($exception->resolution_notes ? " Notes: {$exception->resolution_notes}" : ''),
                    'data' => [
                        'shipment_number' => $shipment->shipment_number,
                        'exception_id' => $exception->id,
                        'status' => $newStatus,
                    ],
                ]);
            }

            $this->auditLogService->log(
                $actor,
                'EXCEPTION_UPDATED',
                'ShipmentException',
                $exception->id,
                $oldValues,
                $exception->only(['status', 'severity', 'resolution_notes', 'resolved_at'])
            );

            return $exception->fresh(['shipment', 'reporter', 'resolver']);
        });
    }
}
