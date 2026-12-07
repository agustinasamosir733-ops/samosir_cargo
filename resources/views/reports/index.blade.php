@extends('layouts.app')

@section('title', 'Reports')
@section('page_title', 'Operational Reports & KPIs')
@section('page_subtitle', 'On-time delivery rate, average delay duration, exception resolution metrics, and CSV export')

@section('content')
<div class="flex justify-end">
    <a href="{{ route('reports.export') }}" class="btn-primary inline-flex items-center gap-2 px-4 py-2.5 text-xs font-semibold">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
        <span>Export Shipments CSV</span>
    </a>
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="soft-card p-5">
        <div class="text-xs font-semibold text-[#8C5B73]">On-Time Delivery Rate</div>
        <div class="text-2xl font-extrabold text-emerald-700 mt-1">{{ $kpis['on_time_rate'] }}%</div>
        <div class="text-[11px] text-[#8C5B73] mt-1">Across {{ $kpis['delivered_shipments'] }} delivered shipment(s)</div>
    </div>
    <div class="soft-card p-5">
        <div class="text-xs font-semibold text-[#8C5B73]">Avg Delay Duration</div>
        <div class="text-2xl font-extrabold text-amber-700 mt-1">{{ $kpis['avg_delay_hours'] }} hrs</div>
        <div class="text-[11px] text-[#8C5B73] mt-1">Across delayed shipments</div>
    </div>
    <div class="soft-card p-5">
        <div class="text-xs font-semibold text-[#8C5B73]">Avg Exception Resolution</div>
        <div class="text-2xl font-extrabold text-[#D875A0] mt-1">{{ $kpis['avg_resolution_hours'] }} hrs</div>
        <div class="text-[11px] text-[#8C5B73] mt-1">Detected &rarr; Resolved</div>
    </div>
    <div class="soft-card p-5">
        <div class="text-xs font-semibold text-[#8C5B73]">Open / Total Exceptions</div>
        <div class="text-2xl font-extrabold text-rose-700 mt-1">{{ $kpis['open_exceptions'] }} / {{ $kpis['total_exceptions'] }}</div>
        <div class="text-[11px] text-[#8C5B73] mt-1">Active operational risks</div>
    </div>
</div>

<div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
    <div class="soft-card p-6">
        <h3 class="text-base font-bold text-[#49323D] mb-4">Exceptions by Category</h3>
        <div class="h-64">
            <canvas id="exceptionTypeChart"></canvas>
        </div>
    </div>

    <div class="soft-card p-6">
        <h3 class="text-base font-bold text-[#49323D] mb-4">Carrier Performance Summary</h3>
        <div class="overflow-x-auto rounded-xl border border-[#F3D1DF]">
            <table class="w-full text-left text-xs">
                <thead class="bg-[#F8DCE8]/70 uppercase text-[#49323D]">
                    <tr>
                        <th class="px-4 py-3">Carrier</th>
                        <th class="px-4 py-3">Total</th>
                        <th class="px-4 py-3">Delivered</th>
                        <th class="px-4 py-3">Delayed</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#F8DCE8]">
                    @foreach($carrierPerformance as $cp)
                        <tr class="hover:bg-[#FFF7FA]">
                            <td class="px-4 py-3 font-bold">{{ $cp->name }} ({{ $cp->mode }})</td>
                            <td class="px-4 py-3">{{ $cp->shipments_count }}</td>
                            <td class="px-4 py-3 text-emerald-700 font-semibold">{{ $cp->delivered_shipments_count }}</td>
                            <td class="px-4 py-3 text-rose-700 font-semibold">{{ $cp->delayed_shipments_count }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const excData = @json($exceptionsByType);
    if (typeof Chart !== 'undefined') {
        new Chart(document.getElementById('exceptionTypeChart'), {
            type: 'bar',
            data: {
                labels: Object.keys(excData).map(t => t.replace(/_/g, ' ')),
                datasets: [{
                    label: 'Count',
                    data: Object.values(excData),
                    backgroundColor: '#D875A0',
                    borderRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
            }
        });
    }
</script>
@endpush
