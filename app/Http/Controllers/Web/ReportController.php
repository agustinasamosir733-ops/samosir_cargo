<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Carrier;
use App\Models\Shipment;
use App\Models\ShipmentException;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(): View
    {
        $totalShipments = Shipment::count();
        $deliveredShipments = Shipment::where('status', Shipment::STATUS_DELIVERED)->count();
        $onTimeDelivered = Shipment::where('status', Shipment::STATUS_DELIVERED)->where('is_delayed', false)->count();
        $onTimeRate = $deliveredShipments > 0 ? round(($onTimeDelivered / $deliveredShipments) * 100, 1) : 100.0;

        $avgDelayHours = round((float) (Shipment::where('is_delayed', true)->avg('delay_hours') ?? 0), 2);

        $resolvedExceptions = ShipmentException::whereNotNull('resolved_at')->get();
        $avgResolutionHours = $resolvedExceptions->count() > 0
            ? round($resolvedExceptions->avg(fn (ShipmentException $e) => $e->detected_at->diffInMinutes($e->resolved_at) / 60), 2)
            : 0.0;

        $exceptionsByType = ShipmentException::query()
            ->selectRaw('type, count(*) as total')
            ->groupBy('type')
            ->pluck('total', 'type')
            ->toArray();

        $carrierPerformance = Carrier::query()
            ->withCount('shipments')
            ->withCount(['shipments as delayed_shipments_count' => fn ($q) => $q->where('is_delayed', true)])
            ->withCount(['shipments as delivered_shipments_count' => fn ($q) => $q->where('status', Shipment::STATUS_DELIVERED)])
            ->orderByDesc('shipments_count')
            ->get();

        return view('reports.index', [
            'kpis' => [
                'total_shipments' => $totalShipments,
                'delivered_shipments' => $deliveredShipments,
                'on_time_rate' => $onTimeRate,
                'avg_delay_hours' => $avgDelayHours,
                'avg_resolution_hours' => $avgResolutionHours,
                'total_exceptions' => ShipmentException::count(),
                'open_exceptions' => ShipmentException::where('status', '!=', ShipmentException::STATUS_RESOLVED)->count(),
            ],
            'exceptionsByType' => $exceptionsByType,
            'carrierPerformance' => $carrierPerformance,
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $shipments = Shipment::with(['customer', 'carrier', 'originLocation', 'destinationLocation'])
            ->orderByDesc('created_at')
            ->get();

        return response()->streamDownload(function () use ($shipments): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'Shipment Number',
                'Reference',
                'Customer',
                'Carrier',
                'Origin',
                'Destination',
                'Cargo Type',
                'Weight (kg)',
                'Volume (m3)',
                'Status',
                'Expected Arrival',
                'Estimated Arrival',
                'Delayed',
                'Delay Hours',
                'Delay Severity',
            ]);

            foreach ($shipments as $s) {
                fputcsv($out, [
                    $s->shipment_number,
                    $s->reference_number,
                    $s->customer?->name,
                    $s->carrier?->name,
                    $s->originLocation?->code,
                    $s->destinationLocation?->code,
                    $s->cargo_type,
                    $s->total_weight,
                    $s->total_volume,
                    $s->status,
                    $s->expected_arrival?->toDateTimeString(),
                    $s->estimated_arrival?->toDateTimeString(),
                    $s->is_delayed ? 'YES' : 'NO',
                    $s->delay_hours,
                    $s->delay_severity,
                ]);
            }

            fclose($out);
        }, 'samosir-cargo-shipments-report.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }
}
