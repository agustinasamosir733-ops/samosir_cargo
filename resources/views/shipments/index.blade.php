@extends('layouts.app')

@section('title', 'Shipments')
@section('page_title', 'Shipment Management')
@section('page_subtitle', 'Search, filter, monitor, and manage global cargo shipments')

@section('content')
<div class="soft-card p-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-5">
        <div>
            <h2 class="text-base font-bold text-[#49323D]">All Shipments</h2>
            <p class="text-xs text-[#8C5B73]">Showing {{ $shipments->firstItem() ?? 0 }}–{{ $shipments->lastItem() ?? 0 }} of {{ $shipments->total() }} shipments</p>
        </div>
        @if(auth()->user()->isAdministrator() || auth()->user()->isOperator())
            <a href="{{ route('shipments.create') }}" class="btn-primary inline-flex items-center justify-center gap-2 px-4 py-2.5 text-sm font-semibold">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                <span>Create Shipment</span>
            </a>
        @endif
    </div>

    <!-- Multi-Filter & Search Form -->
    <form method="GET" action="{{ route('shipments.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 mb-6 p-4 rounded-2xl bg-[#FFF7FA] border border-[#F3D1DF]">
        <div>
            <label class="block text-[11px] font-bold text-[#8C5B73] mb-1">Search</label>
            <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Shipment #, Ref, Cargo, Customer" class="input-pastel w-full px-3 py-2 text-xs" />
        </div>

        <div>
            <label class="block text-[11px] font-bold text-[#8C5B73] mb-1">Status</label>
            <select name="status" class="input-pastel w-full px-3 py-2 text-xs">
                <option value="">All Statuses</option>
                @foreach($statuses as $st)
                    <option value="{{ $st }}" @selected(($filters['status'] ?? '') === $st)>{{ str_replace('_', ' ', $st) }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-[11px] font-bold text-[#8C5B73] mb-1">Carrier</label>
            <select name="carrier_id" class="input-pastel w-full px-3 py-2 text-xs">
                <option value="">All Carriers</option>
                @foreach($carriers as $carrier)
                    <option value="{{ $carrier->id }}" @selected((string) ($filters['carrier_id'] ?? '') === (string) $carrier->id)>{{ $carrier->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-[11px] font-bold text-[#8C5B73] mb-1">Delay Status</label>
            <select name="is_delayed" class="input-pastel w-full px-3 py-2 text-xs">
                <option value="">All Schedules</option>
                <option value="1" @selected(($filters['is_delayed'] ?? '') === '1')>Delayed Only</option>
                <option value="0" @selected(($filters['is_delayed'] ?? '') === '0')>On Schedule</option>
            </select>
        </div>

        <div>
            <label class="block text-[11px] font-bold text-[#8C5B73] mb-1">Origin</label>
            <select name="origin_location_id" class="input-pastel w-full px-3 py-2 text-xs">
                <option value="">Any Origin</option>
                @foreach($locations as $loc)
                    <option value="{{ $loc->id }}" @selected((string) ($filters['origin_location_id'] ?? '') === (string) $loc->id)>{{ $loc->code }} — {{ $loc->city }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-[11px] font-bold text-[#8C5B73] mb-1">Destination</label>
            <select name="destination_location_id" class="input-pastel w-full px-3 py-2 text-xs">
                <option value="">Any Destination</option>
                @foreach($locations as $loc)
                    <option value="{{ $loc->id }}" @selected((string) ($filters['destination_location_id'] ?? '') === (string) $loc->id)>{{ $loc->code }} — {{ $loc->city }}</option>
                @endforeach
            </select>
        </div>

        <div class="grid grid-cols-2 gap-2">
            <div>
                <label class="block text-[11px] font-bold text-[#8C5B73] mb-1">Arrival From</label>
                <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="input-pastel w-full px-2.5 py-2 text-xs" />
            </div>
            <div>
                <label class="block text-[11px] font-bold text-[#8C5B73] mb-1">Arrival To</label>
                <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="input-pastel w-full px-2.5 py-2 text-xs" />
            </div>
        </div>

        <div class="flex items-end gap-2">
            <div class="flex-1">
                <label class="block text-[11px] font-bold text-[#8C5B73] mb-1">Sort By</label>
                <select name="sort_by" class="input-pastel w-full px-2.5 py-2 text-xs">
                    <option value="created_at" @selected(($filters['sort_by'] ?? 'created_at') === 'created_at')>Newest</option>
                    <option value="expected_arrival" @selected(($filters['sort_by'] ?? '') === 'expected_arrival')>Expected Arrival</option>
                    <option value="shipment_number" @selected(($filters['sort_by'] ?? '') === 'shipment_number')>Shipment #</option>
                    <option value="delay_hours" @selected(($filters['sort_by'] ?? '') === 'delay_hours')>Delay Hours</option>
                    <option value="status" @selected(($filters['sort_by'] ?? '') === 'status')>Status</option>
                </select>
            </div>
            <select name="sort_dir" class="input-pastel px-2.5 py-2 text-xs">
                <option value="desc" @selected(($filters['sort_dir'] ?? 'desc') === 'desc')>DESC</option>
                <option value="asc" @selected(($filters['sort_dir'] ?? '') === 'asc')>ASC</option>
            </select>
            <button type="submit" class="btn-primary px-4 py-2 text-xs font-semibold cursor-pointer">Apply</button>
            <a href="{{ route('shipments.index') }}" class="btn-secondary px-3 py-2 text-xs font-semibold">Reset</a>
        </div>
    </form>

    <!-- Table -->
    <div class="overflow-x-auto rounded-xl border border-[#F3D1DF]">
        <table class="w-full text-left text-sm">
            <thead class="bg-[#F8DCE8]/70 text-xs uppercase tracking-wider text-[#49323D]">
                <tr>
                    <th class="px-4 py-3">Shipment</th>
                    <th class="px-4 py-3">Customer</th>
                    <th class="px-4 py-3">Carrier</th>
                    <th class="px-4 py-3">Corridor</th>
                    <th class="px-4 py-3">Cargo / Specs</th>
                    <th class="px-4 py-3">Expected vs ETA</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#F8DCE8] bg-white">
                @forelse($shipments as $shipment)
                    <tr class="hover:bg-[#FFF7FA] transition-colors">
                        <td class="px-4 py-3.5">
                            <a href="{{ route('shipments.show', $shipment) }}" class="font-bold text-[#D875A0] hover:underline">
                                {{ $shipment->shipment_number }}
                            </a>
                            <div class="text-[11px] text-[#8C5B73]">Ref: {{ $shipment->reference_number ?? '-' }}</div>
                        </td>
                        <td class="px-4 py-3.5 text-xs">
                            <div class="font-semibold text-[#49323D]">{{ $shipment->customer?->name }}</div>
                            <div class="text-[11px] text-[#8C5B73]">{{ $shipment->customer?->company_name }}</div>
                        </td>
                        <td class="px-4 py-3.5 text-xs font-medium">
                            {{ $shipment->carrier?->name }}
                            <div class="text-[10px] text-[#8C5B73]">{{ $shipment->carrier?->mode }}</div>
                        </td>
                        <td class="px-4 py-3.5 text-xs">
                            <div class="font-semibold">{{ $shipment->originLocation?->city }} ({{ $shipment->originLocation?->code }})</div>
                            <div class="text-[#D875A0] font-bold">&darr;</div>
                            <div class="font-semibold">{{ $shipment->destinationLocation?->city }} ({{ $shipment->destinationLocation?->code }})</div>
                        </td>
                        <td class="px-4 py-3.5 text-xs">
                            <div class="font-medium">{{ $shipment->cargo_type }}</div>
                            <div class="text-[11px] text-[#8C5B73]">{{ number_format($shipment->total_weight, 1) }} kg • {{ number_format($shipment->total_volume, 2) }} m³</div>
                        </td>
                        <td class="px-4 py-3.5 text-xs">
                            <div>Exp: {{ $shipment->expected_arrival?->format('d M Y H:i') }}</div>
                            <div>ETA: {{ $shipment->estimated_arrival?->format('d M Y H:i') ?? '-' }}</div>
                            @if($shipment->is_delayed)
                                <x-status-badge :value="$shipment->delay_severity ?? 'LOW'" class="mt-1" />
                                <span class="text-[11px] font-bold text-rose-600 ml-1">+{{ $shipment->delay_hours }}h</span>
                            @endif
                        </td>
                        <td class="px-4 py-3.5">
                            <x-status-badge :value="$shipment->status" />
                            @if($shipment->open_exceptions_count > 0)
                                <div class="mt-1 text-[10px] font-bold text-rose-600">{{ $shipment->open_exceptions_count }} Open Exception(s)</div>
                            @endif
                        </td>
                        <td class="px-4 py-3.5 text-right whitespace-nowrap space-x-1">
                            <a href="{{ route('shipments.show', $shipment) }}" class="inline-block px-2.5 py-1.5 rounded-lg bg-[#F8DCE8] hover:bg-[#EFA7C4] text-xs font-semibold text-[#49323D]">View</a>
                            @if(auth()->user()->isAdministrator() || auth()->user()->isOperator())
                                <a href="{{ route('shipments.edit', $shipment) }}" class="inline-block px-2.5 py-1.5 rounded-lg bg-white border border-[#EAC5D5] hover:bg-[#FFF7FA] text-xs font-semibold text-[#49323D]">Edit</a>
                                @if($shipment->status !== 'DELIVERED' || auth()->user()->isAdministrator())
                                    <form method="POST" action="{{ route('shipments.destroy', $shipment) }}" class="inline-block" onsubmit="return confirm('Delete shipment {{ $shipment->shipment_number }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-xs font-semibold text-rose-700 cursor-pointer">Delete</button>
                                    </form>
                                @endif
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-4 py-10 text-center text-xs text-[#8C5B73]">No shipments match your filters.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $shipments->links() }}
    </div>
</div>
@endsection
