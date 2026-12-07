<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Shipment;
use App\Models\ShipmentException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class DashboardController extends Controller
{
    public function stats(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Shipment::class);

        $user = $request->user();

        $baseQuery = fn () => $user->isCustomer()
            ? Shipment::query()->where('customer_id', $user->id)
            : Shipment::query();

        $total      = $baseQuery()->count();
        $inTransit  = $baseQuery()->where('status', Shipment::STATUS_IN_TRANSIT)->count();
        $delivered  = $baseQuery()->where('status', Shipment::STATUS_DELIVERED)->count();
        $delayed    = $baseQuery()->where('is_delayed', true)->count();
        $created    = $baseQuery()->where('status', Shipment::STATUS_CREATED)->count();
        $booked     = $baseQuery()->where('status', Shipment::STATUS_BOOKED)->count();
        $pickedUp   = $baseQuery()->where('status', Shipment::STATUS_PICKED_UP)->count();

        $openExceptions = $user->isCustomer()
            ? ShipmentException::query()
                ->whereHas('shipment', fn ($q) => $q->where('customer_id', $user->id))
                ->where('status', ShipmentException::STATUS_OPEN)->count()
            : ShipmentException::query()->where('status', ShipmentException::STATUS_OPEN)->count();

        $delayRate = $total > 0 ? round(($delayed / $total) * 100, 2) : 0;

        $exceptionTotal = $user->isCustomer()
            ? ShipmentException::query()
                ->whereHas('shipment', fn ($q) => $q->where('customer_id', $user->id))->count()
            : ShipmentException::query()->count();

        $exceptionRate = $total > 0 ? round(($exceptionTotal / $total) * 100, 2) : 0;

        return response()->json([
            'summary' => [
                'total_shipments'   => $total,
                'in_transit'        => $inTransit,
                'delivered'         => $delivered,
                'delayed'           => $delayed,
                'created'           => $created,
                'booked'            => $booked,
                'picked_up'         => $pickedUp,
                'open_exceptions'   => $openExceptions,
                'delay_rate'        => $delayRate,
                'exception_rate'    => $exceptionRate,
            ],
        ], 200);
    }

    public function chartByStatus(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Shipment::class);

        $user = $request->user();

        $query = $user->isCustomer()
            ? Shipment::query()->where('customer_id', $user->id)
            : Shipment::query();

        $data = $query
            ->select('status', DB::raw('COUNT(*) as count'))
            ->groupBy('status')
            ->get()
            ->pluck('count', 'status');

        $statuses = [
            Shipment::STATUS_CREATED,
            Shipment::STATUS_BOOKED,
            Shipment::STATUS_PICKED_UP,
            Shipment::STATUS_IN_TRANSIT,
            Shipment::STATUS_DELIVERED,
        ];

        $result = [];
        foreach ($statuses as $status) {
            $result[] = [
                'status' => $status,
                'count'  => $data->get($status, 0),
            ];
        }

        return response()->json(['data' => $result], 200);
    }

    public function chartByCarrier(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Shipment::class);

        $user = $request->user();

        $query = $user->isCustomer()
            ? Shipment::query()->where('customer_id', $user->id)
            : Shipment::query();

        $data = $query
            ->join('carriers', 'shipments.carrier_id', '=', 'carriers.id')
            ->select('carriers.name as carrier_name', DB::raw('COUNT(shipments.id) as count'))
            ->groupBy('carriers.id', 'carriers.name')
            ->orderByDesc('count')
            ->get();

        return response()->json(['data' => $data], 200);
    }

    public function chartDelayTrend(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Shipment::class);

        $user   = $request->user();
        $days   = max(7, min(90, (int) $request->integer('days', 30)));
        $from   = now()->subDays($days)->startOfDay();

        $query = $user->isCustomer()
            ? Shipment::query()->where('customer_id', $user->id)
            : Shipment::query();

        $data = $query
            ->where('created_at', '>=', $from)
            ->select(
                DB::raw('DATE(created_at) as date'),
                DB::raw('COUNT(*) as total'),
                DB::raw('SUM(CASE WHEN is_delayed = true THEN 1 ELSE 0 END) as delayed')
            )
            ->groupBy(DB::raw('DATE(created_at)'))
            ->orderBy('date')
            ->get();

        return response()->json(['data' => $data, 'days' => $days], 200);
    }

    public function recentActivity(Request $request): JsonResponse
    {
        // Admin only
        if (! $request->user()->isAdministrator()) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $logs = AuditLog::with('user:id,name,role')
            ->orderByDesc('created_at')
            ->limit((int) $request->integer('limit', 20))
            ->get();

        return response()->json(['data' => $logs], 200);
    }
}
