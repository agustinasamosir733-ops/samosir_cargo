@extends('layouts.app')

@section('title', 'Dashboard')
@section('page_title', 'Executive Dashboard')
@section('page_subtitle', 'Live shipment visibility, delay analytics, and operational activity')

@section('content')
<!-- KPI Cards -->
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-6 gap-4">
    <div class="soft-card soft-card-hover p-5">
        <div class="flex items-center justify-between">
            <span class="text-xs font-semibold text-[#8C5B73]">Total Shipments</span>
            <span class="w-9 h-9 rounded-xl bg-[#F8DCE8] text-[#D875A0] flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
            </span>
        </div>
        <div class="text-2xl font-extrabold text-[#49323D] mt-2">{{ $stats['total_shipments'] }}</div>
        <div class="text-[11px] text-[#8C5B73] mt-1">Database live count</div>
    </div>

    <div class="soft-card soft-card-hover p-5">
        <div class="flex items-center justify-between">
            <span class="text-xs font-semibold text-[#8C5B73]">In Transit</span>
            <span class="w-9 h-9 rounded-xl bg-[#F8DCE8] text-[#D875A0] flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
            </span>
        </div>
        <div class="text-2xl font-extrabold text-[#49323D] mt-2">{{ $stats['in_transit'] }}</div>
        <div class="text-[11px] text-[#8C5B73] mt-1">Active corridors</div>
    </div>

    <div class="soft-card soft-card-hover p-5">
        <div class="flex items-center justify-between">
            <span class="text-xs font-semibold text-[#8C5B73]">Delivered</span>
            <span class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </span>
        </div>
        <div class="text-2xl font-extrabold text-emerald-700 mt-2">{{ $stats['delivered'] }}</div>
        <div class="text-[11px] text-[#8C5B73] mt-1">Completed handovers</div>
    </div>

    <div class="soft-card soft-card-hover p-5">
        <div class="flex items-center justify-between">
            <span class="text-xs font-semibold text-[#8C5B73]">Delayed</span>
            <span class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </span>
        </div>
        <div class="text-2xl font-extrabold text-amber-700 mt-2">{{ $stats['delayed'] }}</div>
        <div class="text-[11px] text-[#8C5B73] mt-1">ETA &gt; Expected</div>
    </div>

    <div class="soft-card soft-card-hover p-5">
        <div class="flex items-center justify-between">
            <span class="text-xs font-semibold text-[#8C5B73]">Open Exceptions</span>
            <span class="w-9 h-9 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M5.07 19h13.86c1.54 0 2.5-1.67 1.73-3L13.73 4c-.77-1.33-2.69-1.33-3.46 0L3.34 16c-.77 1.33.19 3 1.73 3z"/></svg>
            </span>
        </div>
        <div class="text-2xl font-extrabold text-rose-700 mt-2">{{ $stats['open_exceptions'] }}</div>
        <div class="text-[11px] text-[#8C5B73] mt-1">Needs attention</div>
    </div>

    <div class="soft-card soft-card-hover p-5 bg-gradient-to-br from-[#F8DCE8] to-white">
        <div class="flex items-center justify-between">
            <span class="text-xs font-semibold text-[#49323D]">Delay Rate</span>
            <span class="w-9 h-9 rounded-xl bg-[#D875A0] text-white flex items-center justify-center font-bold text-xs">%</span>
        </div>
        <div class="text-2xl font-extrabold text-[#D875A0] mt-2">{{ $stats['delay_rate'] }}%</div>
        <div class="text-[11px] text-[#7B5266] mt-1">Delayed / Total</div>
    </div>
</div>

<!-- Charts Section -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="soft-card p-6">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h2 class="text-base font-bold text-[#49323D]">Shipments by Status</h2>
                <p class="text-xs text-[#8C5B73]">Distribution across lifecycle stages</p>
            </div>
        </div>
        <div class="h-64 flex items-center justify-center">
            <canvas id="statusChart"></canvas>
        </div>
    </div>

    <div class="soft-card p-6">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h2 class="text-base font-bold text-[#49323D]">Shipments by Carrier</h2>
                <p class="text-xs text-[#8C5B73]">Active volume per logistics partner</p>
            </div>
        </div>
        <div class="h-64">
            <canvas id="carrierChart"></canvas>
        </div>
    </div>
</div>

<!-- Recent Shipments & Recent Tracking Activities -->
<div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
    <div class="xl:col-span-2 soft-card overflow-hidden">
        <div class="px-6 py-4 border-b border-[#F8DCE8] flex items-center justify-between">
            <div>
                <h2 class="text-base font-bold text-[#49323D]">Recent Shipments</h2>
                <p class="text-xs text-[#8C5B73]">Latest bookings and corridor movements</p>
            </div>
            <a href="{{ route('shipments.index') }}" class="btn-secondary px-3 py-1.5 text-xs font-semibold">View All</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-[#FFF7FA] text-xs uppercase tracking-wider text-[#8C5B73]">
                    <tr>
                        <th class="px-5 py-3">Shipment #</th>
                        <th class="px-5 py-3">Route</th>
                        <th class="px-5 py-3">Carrier</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3">ETA / Delay</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#F8DCE8]">
                    @forelse($recentShipments as $shipment)
                        <tr class="hover:bg-[#FFF7FA]/80 transition-colors">
                            <td class="px-5 py-3.5 font-bold">
                                <a href="{{ route('shipments.show', $shipment) }}" class="text-[#D875A0] hover:underline">
                                    {{ $shipment->shipment_number }}
                                </a>
                                <div class="text-[11px] font-normal text-[#8C5B73]">{{ $shipment->customer?->company_name ?? $shipment->customer?->name }}</div>
                            </td>
                            <td class="px-5 py-3.5 text-xs">
                                <span class="font-semibold">{{ $shipment->originLocation?->code }}</span>
                                <span class="text-[#D875A0] mx-1">&rarr;</span>
                                <span class="font-semibold">{{ $shipment->destinationLocation?->code }}</span>
                            </td>
                            <td class="px-5 py-3.5 text-xs font-medium">{{ $shipment->carrier?->name }}</td>
                            <td class="px-5 py-3.5">
                                <x-status-badge :value="$shipment->status" />
                            </td>
                            <td class="px-5 py-3.5 text-xs">
                                <div>{{ $shipment->estimated_arrival?->format('d M Y H:i') ?? '-' }}</div>
                                @if($shipment->is_delayed)
                                    <span class="text-[11px] font-bold text-rose-600">+{{ $shipment->delay_hours }}h ({{ $shipment->delay_severity }})</span>
                                @else
                                    <span class="text-[11px] font-medium text-emerald-600">On Time</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-xs text-[#8C5B73]">No shipments found yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="soft-card p-6">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h2 class="text-base font-bold text-[#49323D]">Recent Tracking Activities</h2>
                <p class="text-xs text-[#8C5B73]">Chronological checkpoint feed</p>
            </div>
            <a href="{{ route('tracking.index') }}" class="text-xs font-semibold text-[#D875A0] hover:underline">Timeline &rarr;</a>
        </div>

        <div class="space-y-4">
            @forelse($recentTrackingActivities as $event)
                <div class="flex gap-3 items-start pb-3 border-b border-[#F8DCE8] last:border-0 last:pb-0">
                    <div class="w-2.5 h-2.5 rounded-full mt-1.5 shrink-0 {{ $event->event_type === 'EXCEPTION' ? 'bg-rose-500' : 'bg-[#D875A0]' }}"></div>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center justify-between gap-2">
                            <a href="{{ route('shipments.show', $event->shipment_id) }}" class="text-xs font-bold text-[#49323D] hover:text-[#D875A0]">
                                {{ $event->shipment?->shipment_number }}
                            </a>
                            <span class="text-[10px] text-[#8C5B73]">{{ $event->event_time?->diffForHumans() }}</span>
                        </div>
                        <div class="text-xs font-medium text-[#7B5266] truncate">{{ $event->location_name }}</div>
                        <p class="text-[11px] text-[#49323D]/80 mt-0.5 line-clamp-2">{{ $event->description }}</p>
                    </div>
                </div>
            @empty
                <p class="text-xs text-[#8C5B73]">No tracking events recorded yet.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const statusData = @json($statusCounts);
    const carrierStats = @json($carrierStats);

    if (typeof Chart !== 'undefined') {
        new Chart(document.getElementById('statusChart'), {
            type: 'doughnut',
            data: {
                labels: Object.keys(statusData).map(s => s.replace('_', ' ')),
                datasets: [{
                    data: Object.values(statusData),
                    backgroundColor: ['#CBD5E1', '#F8DCE8', '#FCD34D', '#EFA7C4', '#D875A0'],
                    borderColor: '#FFFFFF',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: { color: '#49323D', font: { size: 11 } } }
                }
            }
        });

        new Chart(document.getElementById('carrierChart'), {
            type: 'bar',
            data: {
                labels: carrierStats.map(c => c.name),
                datasets: [{
                    label: 'Shipments',
                    data: carrierStats.map(c => c.count),
                    backgroundColor: '#EFA7C4',
                    hoverBackgroundColor: '#D875A0',
                    borderRadius: 8,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, ticks: { stepSize: 1, color: '#49323D' }, grid: { color: '#F8DCE8' } },
                    x: { ticks: { color: '#49323D' }, grid: { display: false } }
                }
            }
        });
    }
</script>
@endpush
