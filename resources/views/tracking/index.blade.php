@extends('layouts.app')

@section('title', 'Live Tracking Map')
@section('page_title', 'Live Real-Time Shipment Tracking')
@section('page_subtitle', 'SAMOSIR CARGO — Real-time GPS & demo route visibility refreshed automatically every 5 seconds')

@section('content')
<div class="soft-card p-5">
    <form method="GET" action="{{ route('tracking.index') }}" class="grid grid-cols-1 md:grid-cols-3 gap-3 items-end">
        <div>
            <label class="block text-xs font-bold text-[#8C5B73] mb-1">Search by Shipment Number</label>
            <input type="text" name="shipment_number" value="{{ $searchTerm }}" placeholder="e.g. SC-2026-0001" class="input-pastel w-full px-3.5 py-2.5 text-sm" />
        </div>
        <div>
            <label class="block text-xs font-bold text-[#8C5B73] mb-1">Or Select Shipment</label>
            <select name="shipment_id" onchange="this.form.submit()" class="input-pastel w-full px-3.5 py-2.5 text-sm">
                @foreach($shipmentsList as $item)
                    <option value="{{ $item->id }}" @selected($selectedShipment?->id === $item->id)>
                        {{ $item->shipment_number }} — {{ $item->originLocation?->code }} &rarr; {{ $item->destinationLocation?->code }} ({{ $item->status }})
                    </option>
                @endforeach
            </select>
        </div>
        <div class="flex gap-2">
            <button type="submit" class="btn-primary px-5 py-2.5 text-sm font-semibold cursor-pointer">Locate Shipment</button>
            <a href="{{ route('tracking.index') }}" class="btn-secondary px-4 py-2.5 text-sm font-semibold">Reset</a>
        </div>
    </form>
</div>

@if($selectedShipment && $liveState)
    @php
        $pos = $liveState['current_position'];
        $ship = $liveState['shipment'];
        $canOperate = auth()->user()->isAdministrator() || auth()->user()->isOperator();
    @endphp

    <!-- Live Status & Control Strip -->
    <div class="soft-card p-4 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2.5">
            <span id="live-status-pill" class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                <span id="live-status-dot" class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-ping"></span>
                <span id="live-status-text">LIVE • 5s</span>
            </span>

            <span id="live-source-badge" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-[#F8DCE8] text-[#9E3967] border border-[#EFA7C4]">
                {{ str_replace('_', ' ', $pos['tracking_source']) }}
            </span>

            <span class="text-xs text-[#8C5B73]">
                Next sync: <strong id="live-countdown" class="text-[#49323D]">5s</strong> &bull;
                Last Synced: <strong data-live-field="last_synced" class="text-[#49323D]">{{ $liveState['server_time_formatted'] }}</strong>
            </span>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 text-xs">
            <label class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#FFF7FA] border border-[#F3D1DF] font-semibold text-[#49323D] cursor-pointer">
                <input type="checkbox" id="live-follow-vehicle" checked class="accent-[#D875A0]" />
                <span>Follow Vehicle</span>
            </label>
            <button type="button" id="btn-live-refresh" class="btn-secondary px-3.5 py-1.5 font-semibold cursor-pointer">Refresh Now</button>
            <button type="button" id="btn-live-toggle" class="px-3.5 py-1.5 rounded-xl border border-[#EAC5D5] font-semibold text-[#49323D] hover:bg-[#FFF7FA] cursor-pointer">Pause Live</button>
        </div>
    </div>

    <!-- Simulation Notice & API Connection Error Banner -->
    <div id="live-simulation-notice" class="{{ $pos['is_simulation'] ? '' : 'hidden' }} p-3.5 rounded-xl bg-amber-50 border border-amber-300 text-amber-900 text-xs font-semibold flex items-center justify-between gap-3">
        <span>SIMULATION MODE ACTIVE: Displayed vehicle coordinates are simulated demo waypoints for UAS demonstration, not actual hardware GPS telemetry.</span>
    </div>

    <div id="live-error-banner" class="hidden p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold flex items-center justify-between gap-3">
        <span id="live-error-message">Unable to reach live tracking API. Retrying automatically in 5 seconds...</span>
    </div>

    <!-- Detail Live Tracking Information Panel (All 10 Required Fields) -->
    <div class="soft-card p-5">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
            <h2 class="text-base font-bold text-[#49323D]">Live Shipment Telemetry &amp; Details</h2>
            <a href="{{ route('shipments.show', $selectedShipment) }}" class="text-xs font-bold text-[#D875A0] hover:underline">Open Full Shipment Page &rarr;</a>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 text-xs">
            <div class="p-3 rounded-xl bg-[#FFF7FA] border border-[#F3D1DF]">
                <div class="text-[#8C5B73] font-semibold">Shipment Number</div>
                <div data-live-field="shipment_number" class="text-sm font-extrabold text-[#D875A0] mt-0.5">{{ $ship['shipment_number'] }}</div>
            </div>
            <div class="p-3 rounded-xl bg-[#FFF7FA] border border-[#F3D1DF]">
                <div class="text-[#8C5B73] font-semibold">Customer Name</div>
                <div data-live-field="customer_name" class="text-xs font-bold text-[#49323D] mt-0.5">
                    {{ $ship['customer_name'] }}{{ $ship['customer_company'] ? ' (' . $ship['customer_company'] . ')' : '' }}
                </div>
            </div>
            <div class="p-3 rounded-xl bg-[#FFF7FA] border border-[#F3D1DF]">
                <div class="text-[#8C5B73] font-semibold">Carrier</div>
                <div data-live-field="carrier" class="text-xs font-bold text-[#49323D] mt-0.5">{{ $ship['carrier_name'] }} ({{ $ship['carrier_mode'] }})</div>
            </div>
            <div class="p-3 rounded-xl bg-[#FFF7FA] border border-[#F3D1DF]">
                <div class="text-[#8C5B73] font-semibold">Origin</div>
                <div data-live-field="origin" class="text-xs font-bold text-[#49323D] mt-0.5">{{ $liveState['origin']['name'] ?? '-' }} ({{ $liveState['origin']['code'] ?? '-' }})</div>
            </div>
            <div class="p-3 rounded-xl bg-[#FFF7FA] border border-[#F3D1DF]">
                <div class="text-[#8C5B73] font-semibold">Destination</div>
                <div data-live-field="destination" class="text-xs font-bold text-[#49323D] mt-0.5">{{ $liveState['destination']['name'] ?? '-' }} ({{ $liveState['destination']['code'] ?? '-' }})</div>
            </div>

            <div class="p-3 rounded-xl bg-[#FFF7FA] border border-[#F3D1DF]">
                <div class="text-[#8C5B73] font-semibold">Current Location</div>
                <div data-live-field="current_location" class="text-xs font-bold text-[#49323D] mt-0.5">{{ $pos['location'] }}</div>
            </div>
            <div class="p-3 rounded-xl bg-[#FFF7FA] border border-[#F3D1DF]">
                <div class="text-[#8C5B73] font-semibold">Current Status</div>
                <div class="mt-1">
                    <span data-live-field="current_status" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold border">
                        {{ str_replace('_', ' ', $ship['status']) }}
                    </span>
                </div>
            </div>
            <div class="p-3 rounded-xl bg-[#FFF7FA] border border-[#F3D1DF]">
                <div class="text-[#8C5B73] font-semibold">Latitude</div>
                <div data-live-field="latitude" class="text-xs font-mono font-bold text-[#49323D] mt-0.5">
                    {{ $pos['latitude'] !== null ? number_format((float) $pos['latitude'], 6) : '-' }}
                </div>
            </div>
            <div class="p-3 rounded-xl bg-[#FFF7FA] border border-[#F3D1DF]">
                <div class="text-[#8C5B73] font-semibold">Longitude</div>
                <div data-live-field="longitude" class="text-xs font-mono font-bold text-[#49323D] mt-0.5">
                    {{ $pos['longitude'] !== null ? number_format((float) $pos['longitude'], 6) : '-' }}
                </div>
            </div>
            <div class="p-3 rounded-xl bg-[#FFF7FA] border border-[#F3D1DF]">
                <div class="text-[#8C5B73] font-semibold">Last Updated</div>
                <div data-live-field="last_updated" class="text-xs font-bold text-[#49323D] mt-0.5">{{ $pos['event_time_formatted'] }}</div>
            </div>
        </div>

        <!-- Status Color Legend -->
        <div class="mt-4 pt-3 border-t border-[#F8DCE8] flex flex-wrap items-center gap-2 text-[11px]">
            <span class="font-bold text-[#8C5B73] mr-1">Status Legend:</span>
            <x-status-badge value="CREATED" />
            <x-status-badge value="BOOKED" />
            <x-status-badge value="PICKED_UP" />
            <x-status-badge value="IN_TRANSIT" />
            <x-status-badge value="DELIVERED" />
        </div>
    </div>

    <!-- Live Map + Live History Timeline -->
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        <div class="soft-card p-6 xl:col-span-7">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                <div>
                    <h2 class="text-base font-bold text-[#49323D]">Real-Time Route &amp; Vehicle Map</h2>
                    <p class="text-xs text-[#8C5B73]">Origin, destination, traveled route, planned corridor, and live vehicle marker</p>
                </div>
                <span class="text-[11px] font-semibold text-[#8C5B73]">Leaflet.js + OpenStreetMap</span>
            </div>
            <div id="tracking-map" class="w-full h-[28rem] border border-[#F3D1DF]"></div>
        </div>

        <div class="soft-card p-6 xl:col-span-5">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-base font-bold text-[#49323D]">Tracking History Timeline</h2>
                    <p class="text-xs text-[#8C5B73]">Append-only event log (auto-updates live)</p>
                </div>
                <span id="live-timeline-count" class="px-2.5 py-1 rounded-full bg-[#F8DCE8] text-[#49323D] text-xs font-bold">
                    {{ count($liveState['timeline']) }} Events
                </span>
            </div>
            <div id="live-timeline-container" class="space-y-3 max-h-[28rem] overflow-y-auto pr-2"></div>
        </div>
    </div>

    @if($canOperate && $selectedShipment->status !== 'DELIVERED')
        <!-- Dual Coordinate Modes (Operator / Admin Only) -->
        <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
            <!-- Mode A: GPS Real-Time -->
            <div class="soft-card p-6">
                <div class="flex items-center justify-between mb-2">
                    <h3 class="text-base font-bold text-[#49323D]">Mode A: GPS Real-Time Input</h3>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">GPS REAL-TIME</span>
                </div>
                <p class="text-xs text-[#8C5B73] mb-4">Accepts actual vehicle/device GPS coordinates and stores them to MySQL without reload.</p>

                <form id="gps-live-form" class="space-y-3">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold mb-1">Latitude *</label>
                            <input type="number" step="0.000001" min="-90" max="90" name="latitude" required placeholder="-6.102500" class="input-pastel w-full px-3 py-2 text-xs" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1">Longitude *</label>
                            <input type="number" step="0.000001" min="-180" max="180" name="longitude" required placeholder="106.880600" class="input-pastel w-full px-3 py-2 text-xs" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-semibold mb-1">Location Label</label>
                            <input type="text" name="location" placeholder="e.g. Malacca Strait" class="input-pastel w-full px-3 py-2 text-xs" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1">Status</label>
                            <select name="status" class="input-pastel w-full px-3 py-2 text-xs">
                                <option value="">Keep ({{ $selectedShipment->status }})</option>
                                @foreach($allowedNextStatuses as $st)
                                    <option value="{{ $st }}">Advance &rarr; {{ $st }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1">Speed (km/h)</label>
                            <input type="number" step="0.1" min="0" name="speed_kmh" placeholder="32.5" class="input-pastel w-full px-3 py-2 text-xs" />
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold mb-1">Description</label>
                        <input type="text" name="description" placeholder="Actual GPS telemetry note..." class="input-pastel w-full px-3 py-2 text-xs" />
                    </div>

                    <div class="flex flex-wrap items-center gap-2 pt-1">
                        <button type="submit" class="btn-primary px-4 py-2 text-xs font-semibold cursor-pointer">Send GPS Ping</button>
                        <button type="button" id="btn-browser-gps" class="btn-secondary px-4 py-2 text-xs font-semibold cursor-pointer">Use Device GPS</button>
                        <span id="gps-feedback" class="text-xs font-semibold"></span>
                    </div>
                </form>
            </div>

            <!-- Mode B: Demo Tracking Simulation -->
            <div class="soft-card p-6">
                <div class="flex items-center justify-between mb-2">
                    <h3 class="text-base font-bold text-[#49323D]">Mode B: Demo Tracking Simulation</h3>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-300">SIMULATION</span>
                </div>
                <p class="text-xs text-[#8C5B73] mb-4">
                    Use when GPS hardware is unavailable. Generates route waypoints between Origin &amp; Destination and marks every record as <strong>SIMULATION</strong>.
                </p>

                <div class="p-4 rounded-xl bg-[#FFF7FA] border border-[#F3D1DF] space-y-3">
                    <div class="text-xs text-[#49323D]">
                        Corridor: <strong>{{ $liveState['origin']['city'] ?? '-' }}</strong> &rarr; <strong>{{ $liveState['destination']['city'] ?? '-' }}</strong>
                    </div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <button type="button" id="btn-simulate-step" class="btn-primary px-4 py-2 text-xs font-bold cursor-pointer">
                            Simulate Movement (+1 Step)
                        </button>
                        <button type="button" id="btn-auto-simulate" class="btn-secondary px-4 py-2 text-xs font-bold cursor-pointer">
                            Auto-Play Demo (5s)
                        </button>
                        @if($selectedShipment->status === 'IN_TRANSIT')
                            <button type="button" id="btn-simulate-deliver" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold cursor-pointer transition-colors">
                                Simulate Arrival (DELIVERED)
                            </button>
                        @endif
                    </div>
                    <div id="simulation-feedback" class="text-xs font-semibold min-h-[1rem]"></div>
                </div>
            </div>
        </div>

        <!-- Existing Manual Tracking Event Form Preserved -->
        <div class="soft-card p-6">
            <h3 class="text-base font-bold text-[#49323D] mb-3">Quick Add Manual Tracking Event for {{ $selectedShipment->shipment_number }}</h3>
            <form method="POST" action="{{ route('shipments.tracking.store', $selectedShipment) }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
                @csrf
                <div>
                    <label class="block text-xs font-semibold mb-1">Event Type</label>
                    <select name="event_type" required class="input-pastel w-full px-3 py-2 text-xs">
                        <option value="STATUS_UPDATE">STATUS UPDATE</option>
                        <option value="DEPARTED">DEPARTED</option>
                        <option value="ARRIVED_HUB">ARRIVED HUB</option>
                        <option value="CUSTOMS_CHECK">CUSTOMS CHECK</option>
                        <option value="IN_TRANSIT">IN TRANSIT</option>
                        <option value="OUT_FOR_DELIVERY">OUT FOR DELIVERY</option>
                        <option value="DELIVERED">DELIVERED</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Status</label>
                    <select name="status" class="input-pastel w-full px-3 py-2 text-xs">
                        <option value="{{ $selectedShipment->status }}">Keep {{ $selectedShipment->status }}</option>
                        @foreach($allowedNextStatuses as $st)
                            <option value="{{ $st }}">Advance &rarr; {{ $st }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Location Hub</label>
                    <select name="location_id" class="input-pastel w-full px-3 py-2 text-xs">
                        <option value="">Custom Location</option>
                        @foreach($locations as $loc)
                            <option value="{{ $loc->id }}">{{ $loc->code }} — {{ $loc->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Custom Location Name</label>
                    <input type="text" name="location_name" placeholder="Optional if hub chosen" class="input-pastel w-full px-3 py-2 text-xs" />
                </div>
                <div class="sm:col-span-2 lg:col-span-3">
                    <label class="block text-xs font-semibold mb-1">Description *</label>
                    <input type="text" name="description" required placeholder="Checkpoint update details..." class="input-pastel w-full px-3 py-2 text-xs" />
                </div>
                <div>
                    <button type="submit" class="btn-primary w-full py-2 text-xs font-semibold cursor-pointer">Save Event</button>
                </div>
            </form>
        </div>
    @endif
@else
    <div class="soft-card p-8 text-center text-sm text-[#8C5B73]">
        No matching shipment found. Try searching another shipment number.
    </div>
@endif
@endsection

@if($selectedShipment && $liveState)
@push('scripts')
    @include('tracking.partials.live-map-script', ['mapId' => 'tracking-map', 'liveState' => $liveState])
@endpush
@endif
