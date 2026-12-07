<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GpsWebhookController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService
    ) {
    }

    /**
     * POST /api/webhook/gps
     *
     * Accepts GPS pings from IoT devices / vehicle trackers.
     * Authentication: X-GPS-API-Key header validated against GPS_WEBHOOK_API_KEY in .env
     * No Sanctum auth — this is a machine-to-machine endpoint.
     */
    public function receive(Request $request): JsonResponse
    {
        // --- API Key auth ---
        $apiKey         = config('app.gps_webhook_api_key');
        $providedKey    = $request->header('X-GPS-API-Key');

        if (empty($apiKey) || ! hash_equals((string) $apiKey, (string) $providedKey)) {
            return response()->json(['message' => 'Unauthorized. Invalid or missing GPS API key.'], 401);
        }

        // --- Validate payload ---
        $data = $request->validate([
            'shipment_number' => ['required', 'string', 'max:50'],
            'latitude'        => ['required', 'numeric', 'between:-90,90'],
            'longitude'       => ['required', 'numeric', 'between:-180,180'],
            'location_name'   => ['nullable', 'string', 'max:255'],
            'description'     => ['nullable', 'string', 'max:1000'],
            'speed_kmh'       => ['nullable', 'numeric', 'min:0'],
            'heading'         => ['nullable', 'numeric', 'between:0,360'],
            'event_time'      => ['nullable', 'date'],
            'device_id'       => ['nullable', 'string', 'max:100'],
        ]);

        $shipment = Shipment::query()
            ->where('shipment_number', strtoupper(trim($data['shipment_number'])))
            ->first();

        if (! $shipment) {
            return response()->json([
                'message' => "Shipment '{$data['shipment_number']}' not found.",
            ], 404);
        }

        // Create a GPS tracking event
        $event = DB::transaction(function () use ($data, $shipment): TrackingEvent {
            return TrackingEvent::create([
                'shipment_id'     => $shipment->id,
                'recorded_by'     => null,   // machine origin — no user FK
                'created_by'      => null,   // must stay null to avoid FK violation
                'event_type'      => TrackingEvent::TYPE_GPS_PING,
                'status'          => $shipment->status,
                'location_name'   => $data['location_name'] ?? 'GPS Update',
                'latitude'        => (float) $data['latitude'],
                'longitude'       => (float) $data['longitude'],
                'description'     => $data['description'] ?? ('GPS ping from device ' . ($data['device_id'] ?? 'unknown')),
                'event_time'      => $data['event_time'] ?? now(),
                'tracking_source' => TrackingEvent::SOURCE_GPS_REALTIME,
                'is_simulation'   => false,
                'speed_kmh'       => isset($data['speed_kmh']) ? (float) $data['speed_kmh'] : null,
                'heading'         => isset($data['heading']) ? (float) $data['heading'] : null,
            ]);
        });

        $this->auditLogService->log(
            null,
            'GPS_WEBHOOK_RECEIVED',
            'Shipment',
            $shipment->id,
            null,
            [
                'shipment_number' => $shipment->shipment_number,
                'latitude'        => $data['latitude'],
                'longitude'       => $data['longitude'],
                'device_id'       => $data['device_id'] ?? null,
            ],
            $request
        );

        return response()->json([
            'message'    => 'GPS position recorded.',
            'event_id'   => $event->id,
            'shipment'   => $shipment->shipment_number,
            'recorded_at' => $event->event_time,
        ], 201);
    }

    /**
     * POST /api/webhook/gps/batch
     * Accept multiple GPS pings in one request.
     */
    public function receiveBatch(Request $request): JsonResponse
    {
        $apiKey      = config('app.gps_webhook_api_key');
        $providedKey = $request->header('X-GPS-API-Key');

        if (empty($apiKey) || ! hash_equals((string) $apiKey, (string) $providedKey)) {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }

        $validated = $request->validate([
            'pings'                    => ['required', 'array', 'min:1', 'max:50'],
            'pings.*.shipment_number'  => ['required', 'string', 'max:50'],
            'pings.*.latitude'         => ['required', 'numeric', 'between:-90,90'],
            'pings.*.longitude'        => ['required', 'numeric', 'between:-180,180'],
            'pings.*.location_name'    => ['nullable', 'string', 'max:255'],
            'pings.*.description'      => ['nullable', 'string', 'max:1000'],
            'pings.*.speed_kmh'        => ['nullable', 'numeric', 'min:0'],
            'pings.*.heading'          => ['nullable', 'numeric', 'between:0,360'],
            'pings.*.event_time'       => ['nullable', 'date'],
            'pings.*.device_id'        => ['nullable', 'string', 'max:100'],
        ]);

        $results  = [];
        $recorded = 0;
        $failed   = 0;

        foreach ($validated['pings'] as $ping) {
            $shipment = Shipment::query()
                ->where('shipment_number', strtoupper(trim($ping['shipment_number'])))
                ->first();

            if (! $shipment) {
                $results[] = ['shipment_number' => $ping['shipment_number'], 'status' => 'not_found'];
                $failed++;
                continue;
            }

            $event = TrackingEvent::create([
                'shipment_id'     => $shipment->id,
                'recorded_by'     => null,
                'created_by'      => null,
                'event_type'      => TrackingEvent::TYPE_GPS_PING,
                'status'          => $shipment->status,
                'location_name'   => $ping['location_name'] ?? 'GPS Update',
                'latitude'        => (float) $ping['latitude'],
                'longitude'       => (float) $ping['longitude'],
                'description'     => $ping['description'] ?? 'GPS batch ping',
                'event_time'      => $ping['event_time'] ?? now(),
                'tracking_source' => TrackingEvent::SOURCE_GPS_REALTIME,
                'is_simulation'   => false,
                'speed_kmh'       => isset($ping['speed_kmh']) ? (float) $ping['speed_kmh'] : null,
                'heading'         => isset($ping['heading']) ? (float) $ping['heading'] : null,
            ]);

            $results[] = ['shipment_number' => $ping['shipment_number'], 'status' => 'recorded', 'event_id' => $event->id];
            $recorded++;
        }

        return response()->json([
            'message'  => "Batch processed: {$recorded} recorded, {$failed} failed.",
            'recorded' => $recorded,
            'failed'   => $failed,
            'results'  => $results,
        ], 201);
    }
}
