@extends('layouts.app')

@section('title', $shipment->shipment_number)
@section('page_title', 'Shipment ' . $shipment->shipment_number)
@section('page_subtitle', $shipment->originLocation?->city . ' (' . $shipment->originLocation?->code . ') → ' . $shipment->destinationLocation?->city . ' (' . $shipment->destinationLocation?->code . ')')

@section('content')
@php
    $canOperate = auth()->user()->isAdministrator() || auth()->user()->isOperator();
    $latestEvent = $shipment->trackingEvents->last();
    $steps = \App\Models\Shipment::STATUSES;
    $currentIdx = array_search($shipment->status, $steps, true);
@endphp

<!-- Top Summary & Status Stepper -->
<div class="soft-card p-6">
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 mb-6">
        <div class="flex flex-wrap items-center gap-3">
            <x-status-badge :value="$shipment->status" class="text-xs px-3 py-1" />
            @if($shipment->is_delayed)
                <span class="px-3 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-800 border border-rose-200">
                    DELAYED +{{ $shipment->delay_hours }}h ({{ $shipment->delay_severity }})
                </span>
            @else
                <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                    ON SCHEDULE
                </span>
            @endif
            <span class="text-xs text-[#8C5B73]">Ref: <strong>{{ $shipment->reference_number ?? '-' }}</strong></span>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('shipments.show', ['shipment' => $shipment, 'check_weather' => 1]) }}" class="btn-secondary px-3.5 py-2 text-xs font-semibold">
                Check Route Weather
            </a>
            @if($canOperate)
                <a href="{{ route('shipments.edit', $shipment) }}" class="btn-primary px-4 py-2 text-xs font-semibold">Edit Shipment</a>
            @endif
            <a href="{{ route('shipments.index') }}" class="px-3.5 py-2 rounded-xl border border-[#EAC5D5] text-xs font-semibold hover:bg-[#FFF7FA]">Back</a>
        </div>
    </div>

    <!-- Lifecycle Stepper -->
    <div class="grid grid-cols-5 gap-2 mb-6">
        @foreach($steps as $idx => $step)
            @php $completed = $currentIdx !== false && $idx <= $currentIdx; @endphp
            <div class="text-center">
                <div class="h-2 rounded-full mb-1.5 {{ $completed ? 'bg-[#D875A0]' : 'bg-[#F8DCE8]' }}"></div>
                <span class="text-[10px] sm:text-xs font-bold {{ $completed ? 'text-[#49323D]' : 'text-[#8C5B73]/60' }}">
                    {{ str_replace('_', ' ', $step) }}
                </span>
            </div>
        @endforeach
    </div>

    <!-- Key Details Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
        <div class="p-3.5 rounded-xl bg-[#FFF7FA] border border-[#F3D1DF]">
            <div class="text-[#8C5B73] font-semibold">Customer</div>
            <div class="text-sm font-bold text-[#49323D] mt-0.5">{{ $shipment->customer?->name }}</div>
            <div class="text-[#7B5266]">{{ $shipment->customer?->company_name }}</div>
        </div>
        <div class="p-3.5 rounded-xl bg-[#FFF7FA] border border-[#F3D1DF]">
            <div class="text-[#8C5B73] font-semibold">Carrier &amp; Cargo</div>
            <div class="text-sm font-bold text-[#49323D] mt-0.5">{{ $shipment->carrier?->name }} ({{ $shipment->carrier?->mode }})</div>
            <div class="text-[#7B5266]">{{ $shipment->cargo_type }} • {{ number_format($shipment->total_weight, 1) }} kg</div>
        </div>
        <div class="p-3.5 rounded-xl bg-[#FFF7FA] border border-[#F3D1DF]">
            <div class="text-[#8C5B73] font-semibold">Current Location</div>
            <div data-live-field="current_location" class="text-sm font-bold text-[#49323D] mt-0.5">{{ $latestEvent?->location ?? $latestEvent?->location_name ?? $shipment->originLocation?->name }}</div>
            <div class="text-[#7B5266]">Updated <span data-live-field="last_updated">{{ $latestEvent?->event_time?->format('d M Y H:i:s') ?? 'N/A' }}</span></div>
        </div>
        <div class="p-3.5 rounded-xl bg-[#FFF7FA] border border-[#F3D1DF]">
            <div class="text-[#8C5B73] font-semibold">Schedule (Exp &rarr; ETA)</div>
            <div class="text-xs font-bold text-[#49323D] mt-0.5">Exp: {{ $shipment->expected_arrival?->format('d M Y H:i') }}</div>
            <div class="text-xs font-bold text-[#D875A0]">ETA: {{ ($shipment->actual_arrival ?? $shipment->estimated_arrival)?->format('d M Y H:i') ?? '-' }}</div>
        </div>
    </div>

    <!-- ETA & Delay Rule Breakdown -->
    <div class="mt-4 p-4 rounded-xl bg-[#F8DCE8]/50 border border-[#EFA7C4] text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-2">
        <div>
            <span class="font-bold text-[#49323D]">ETA &amp; Delay Rule Evaluation:</span>
            <span class="text-[#49323D] ml-1">{{ $etaEvaluation['rule_explanation'] }}</span>
            @if($shipment->delay_reason)
                <span class="block sm:inline sm:ml-2 text-rose-700 font-semibold">Reason: {{ $shipment->delay_reason }}</span>
            @endif
        </div>
        <div class="text-[11px] font-semibold text-[#7B5266] shrink-0">
            Active Thresholds: 0–{{ $etaEvaluation['thresholds']['low_max_hours'] }}h LOW | &le;{{ $etaEvaluation['thresholds']['medium_max_hours'] }}h MEDIUM | &gt;{{ $etaEvaluation['thresholds']['medium_max_hours'] }}h HIGH
        </div>
    </div>

    @if($weather !== null)
        <div class="mt-4 p-4 rounded-xl bg-white border border-[#EFA7C4] text-xs">
            <div class="flex items-center justify-between mb-1">
                <span class="font-bold text-[#49323D]">External Weather Snapshot ({{ $weather['provider'] }})</span>
                <span class="text-[11px] text-[#8C5B73]">{{ $weather['disclaimer'] }}</span>
            </div>
            @if($weather['success'])
                <div class="flex flex-wrap gap-6 mt-2">
                    <div>Condition: <strong>{{ $weather['data']['condition'] }}</strong></div>
                    <div>Temp: <strong>{{ $weather['data']['temperature_c'] }} °C</strong></div>
                    <div>Wind: <strong>{{ $weather['data']['wind_speed_kmh'] }} km/h</strong></div>
                    <div>Observed: <strong>{{ $weather['data']['observed_at'] }}</strong></div>
                </div>
            @else
                <div class="text-rose-700 font-medium mt-1">{{ $weather['error'] }}</div>
            @endif
        </div>
    @endif
</div>

<!-- Map + Timeline Grid -->
<div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
    <!-- Interactive Route Map -->
    <div class="soft-card p-6">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
            <div>
                <h2 class="text-base font-bold text-[#49323D] flex items-center gap-2">
                    <span>Live Route &amp; Checkpoint Map</span>
                    <span id="live-status-pill" class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                        <span id="live-status-dot" class="w-2 h-2 rounded-full bg-emerald-500 animate-ping"></span>
                        <span id="live-status-text">LIVE • 5s</span>
                    </span>
                </h2>
                <p class="text-xs text-[#8C5B73]">Origin, destination, vehicle marker, and historical coordinates</p>
            </div>
            <div class="flex items-center gap-2">
                <span id="live-source-badge" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#F8DCE8] text-[#9E3967] border border-[#EFA7C4]">
                    {{ str_replace('_', ' ', $liveState['current_position']['tracking_source']) }}
                </span>
                <a href="{{ route('tracking.index', ['shipment_id' => $shipment->id]) }}" class="text-xs font-bold text-[#D875A0] hover:underline">Open Full Live Hub &rarr;</a>
            </div>
        </div>
        <div id="live-error-banner" class="hidden mb-3 p-2.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold">
            <span id="live-error-message"></span>
        </div>
        <div id="shipment-map" class="w-full h-96 border border-[#F3D1DF]"></div>
        <div class="mt-2.5 flex flex-wrap items-center justify-between gap-2 text-[11px] text-[#8C5B73]">
            <span>Coords: <strong data-live-field="latitude">{{ $liveState['current_position']['latitude'] ?? '-' }}</strong>, <strong data-live-field="longitude">{{ $liveState['current_position']['longitude'] ?? '-' }}</strong></span>
            <span>Last Updated: <strong data-live-field="last_updated">{{ $liveState['current_position']['event_time_formatted'] }}</strong> &bull; Next sync: <strong id="live-countdown">5s</strong></span>
        </div>
    </div>

    <!-- Chronological Tracking Timeline -->
    <div class="soft-card p-6">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h2 class="text-base font-bold text-[#49323D]">Chronological Tracking Timeline</h2>
                <p class="text-xs text-[#8C5B73]">Immutable history distinguishing normal vs exception events</p>
            </div>
            <span id="live-timeline-count" class="px-2.5 py-1 rounded-full bg-[#F8DCE8] text-[#49323D] text-xs font-bold">{{ $shipment->trackingEvents->count() }} Events</span>
        </div>

        <div id="live-timeline-container" class="space-y-4 max-h-96 overflow-y-auto pr-2">
            @forelse($shipment->trackingEvents as $ev)
                @php $isExc = $ev->event_type === \App\Models\TrackingEvent::TYPE_EXCEPTION; @endphp
                <div class="relative pl-6 pb-4 border-l-2 {{ $isExc ? 'border-rose-400' : 'border-[#EFA7C4]' }} last:border-l-transparent">
                    <span class="absolute -left-[9px] top-1 w-4 h-4 rounded-full border-2 border-white {{ $isExc ? 'bg-rose-500' : 'bg-[#D875A0]' }}"></span>
                    <div class="p-3.5 rounded-xl border {{ $isExc ? 'bg-rose-50/70 border-rose-200' : 'bg-[#FFF7FA] border-[#F3D1DF]' }}">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-1">
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-extrabold {{ $isExc ? 'text-rose-700' : 'text-[#D875A0]' }}">
                                    {{ str_replace('_', ' ', $ev->event_type) }}
                                </span>
                                @if($ev->status)
                                    <x-status-badge :value="$ev->status" />
                                @endif
                            </div>
                            <span class="text-[11px] font-medium text-[#8C5B73]">{{ $ev->event_time?->format('d M Y H:i') }}</span>
                        </div>
                        <div class="text-xs font-bold text-[#49323D]">{{ $ev->location_name }}</div>
                        <p class="text-xs text-[#49323D]/85 mt-1">{{ $ev->description }}</p>
                        <div class="text-[10px] text-[#8C5B73] mt-1.5 flex items-center justify-between">
                            <span>Recorded by: <strong>{{ $ev->recorder?->name ?? 'System' }}</strong></span>
                            @if($ev->latitude && $ev->longitude)
                                <span>Coords: {{ number_format($ev->latitude, 4) }}, {{ number_format($ev->longitude, 4) }}</span>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <p class="text-xs text-[#8C5B73]">No tracking events available.</p>
            @endforelse
        </div>
    </div>
</div>

<!-- Operator / Admin Action Forms -->
@if($canOperate)
<div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
    <!-- Add Tracking Event -->
    <div class="soft-card p-6">
        <h3 class="text-base font-bold text-[#49323D] mb-1">Add Tracking Event</h3>
        <p class="text-xs text-[#8C5B73] mb-4">Validates lifecycle transitions: <code>CREATED &rarr; BOOKED &rarr; PICKED_UP &rarr; IN_TRANSIT &rarr; DELIVERED</code></p>

        @if($shipment->status === 'DELIVERED')
            <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold">
                This shipment is in terminal <strong>DELIVERED</strong> status. Further lifecycle transitions are locked.
            </div>
        @else
            <form method="POST" action="{{ route('shipments.tracking.store', $shipment) }}" class="space-y-3">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold mb-1">Event Type *</label>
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
                        <label class="block text-xs font-semibold mb-1">Lifecycle Status</label>
                        <select name="status" class="input-pastel w-full px-3 py-2 text-xs">
                            <option value="{{ $shipment->status }}">Keep Current ({{ $shipment->status }})</option>
                            @foreach($allowedNextStatuses as $nextStatus)
                                <option value="{{ $nextStatus }}">Advance &rarr; {{ $nextStatus }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold mb-1">Checkpoint Hub (Optional)</label>
                        <select name="location_id" class="input-pastel w-full px-3 py-2 text-xs">
                            <option value="">Custom Location Name</option>
                            @foreach($locations as $loc)
                                <option value="{{ $loc->id }}">{{ $loc->code }} — {{ $loc->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Location Name</label>
                        <input type="text" name="location_name" placeholder="e.g. PSA Singapore Terminal" class="input-pastel w-full px-3 py-2 text-xs" />
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-semibold mb-1">Event Time</label>
                        <input type="datetime-local" name="event_time" value="{{ now()->format('Y-m-d\TH:i') }}" class="input-pastel w-full px-2.5 py-2 text-xs" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Updated ETA (Optional)</label>
                        <input type="datetime-local" name="estimated_arrival" class="input-pastel w-full px-2.5 py-2 text-xs" />
                    </div>
                    <div class="grid grid-cols-2 gap-1.5">
                        <div>
                            <label class="block text-xs font-semibold mb-1">Lat</label>
                            <input type="number" step="0.000001" name="latitude" placeholder="1.26" class="input-pastel w-full px-2 py-2 text-xs" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1">Lng</label>
                            <input type="number" step="0.000001" name="longitude" placeholder="103.82" class="input-pastel w-full px-2 py-2 text-xs" />
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold mb-1">Event Description *</label>
                    <textarea name="description" rows="2" required placeholder="Describe vessel arrival, gate-in, customs clearance, or delivery handover..." class="input-pastel w-full px-3 py-2 text-xs"></textarea>
                </div>

                <button type="submit" class="btn-primary px-5 py-2 text-xs font-semibold cursor-pointer">Record Tracking Event</button>
            </form>
        @endif
    </div>

    <!-- Report Shipment Exception -->
    <div class="soft-card p-6">
        <h3 class="text-base font-bold text-[#49323D] mb-1">Report Exception</h3>
        <p class="text-xs text-[#8C5B73] mb-4">Logs an exception record, marks timeline alert, and notifies customer</p>

        <form method="POST" action="{{ route('shipments.exceptions.store', $shipment) }}" class="space-y-3">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold mb-1">Exception Type *</label>
                    <select name="type" required class="input-pastel w-full px-3 py-2 text-xs">
                        @foreach($exceptionTypes as $type)
                            <option value="{{ $type }}">{{ str_replace('_', ' ', $type) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Severity *</label>
                    <select name="severity" required class="input-pastel w-full px-3 py-2 text-xs">
                        <option value="LOW">LOW</option>
                        <option value="MEDIUM" selected>MEDIUM</option>
                        <option value="HIGH">HIGH</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold mb-1">Title *</label>
                    <input type="text" name="title" required placeholder="e.g. Customs Inspection Hold" class="input-pastel w-full px-3 py-2 text-xs" />
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Revised ETA (Optional)</label>
                    <input type="datetime-local" name="estimated_arrival" class="input-pastel w-full px-3 py-2 text-xs" />
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold mb-1">Description *</label>
                <textarea name="description" rows="2" required placeholder="Provide operational details and required follow-up..." class="input-pastel w-full px-3 py-2 text-xs"></textarea>
            </div>

            <button type="submit" class="px-5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold cursor-pointer transition-colors">
                Report Exception
            </button>
        </form>
    </div>
</div>
@endif

<!-- Exceptions List & Cargo Items -->
<div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
    <div class="soft-card p-6">
        <h3 class="text-base font-bold text-[#49323D] mb-4">Shipment Exceptions ({{ $shipment->exceptions->count() }})</h3>
        <div class="space-y-3">
            @forelse($shipment->exceptions as $exc)
                <div class="p-4 rounded-xl bg-[#FFF7FA] border border-[#F3D1DF] text-xs space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-bold text-sm text-[#49323D]">{{ $exc->title }}</span>
                        <div class="flex items-center gap-1.5">
                            <x-status-badge :value="$exc->severity" />
                            <x-status-badge :value="$exc->status" />
                        </div>
                    </div>
                    <div class="text-[#8C5B73]">Type: <strong>{{ str_replace('_', ' ', $exc->type) }}</strong> &bull; Detected: {{ $exc->detected_at?->format('d M Y H:i') }}</div>
                    <p class="text-[#49323D]">{{ $exc->description }}</p>
                    @if($exc->resolved_at)
                        <div class="text-emerald-700 font-semibold">Resolved {{ $exc->resolved_at->format('d M Y H:i') }} by {{ $exc->resolver?->name ?? 'Operator' }} — {{ $exc->resolution_notes }}</div>
                    @endif
                    @if($canOperate && $exc->status !== 'RESOLVED')
                        <form method="POST" action="{{ route('exceptions.update', $exc) }}" class="pt-2 border-t border-[#F3D1DF] flex flex-wrap gap-2 items-center">
                            @csrf
                            @method('PATCH')
                            <select name="status" class="input-pastel px-2.5 py-1.5 text-xs">
                                <option value="INVESTIGATING" @selected($exc->status === 'INVESTIGATING')>INVESTIGATING</option>
                                <option value="RESOLVED">RESOLVED</option>
                            </select>
                            <input type="text" name="resolution_notes" placeholder="Resolution notes..." class="input-pastel flex-1 px-2.5 py-1.5 text-xs" />
                            <button type="submit" class="btn-primary px-3 py-1.5 text-xs font-semibold cursor-pointer">Update</button>
                        </form>
                    @endif
                </div>
            @empty
                <p class="text-xs text-[#8C5B73]">No exceptions recorded for this shipment.</p>
            @endforelse
        </div>
    </div>

    <div class="soft-card p-6">
        <h3 class="text-base font-bold text-[#49323D] mb-4">Cargo Items Manifest ({{ $shipment->items->count() }})</h3>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-[#FFF7FA] text-[#8C5B73] uppercase">
                    <tr>
                        <th class="px-3 py-2">SKU</th>
                        <th class="px-3 py-2">Item</th>
                        <th class="px-3 py-2">Qty</th>
                        <th class="px-3 py-2">Weight</th>
                        <th class="px-3 py-2">HS Code</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#F8DCE8]">
                    @forelse($shipment->items as $item)
                        <tr>
                            <td class="px-3 py-2.5 font-mono">{{ $item->sku ?? '-' }}</td>
                            <td class="px-3 py-2.5 font-semibold">{{ $item->name }}</td>
                            <td class="px-3 py-2.5">{{ $item->quantity }} {{ $item->unit }}</td>
                            <td class="px-3 py-2.5">{{ number_format($item->weight, 1) }} kg</td>
                            <td class="px-3 py-2.5">{{ $item->hs_code ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-3 py-6 text-center text-[#8C5B73]">No itemized cargo lines attached.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    @include('tracking.partials.live-map-script', ['mapId' => 'shipment-map', 'liveState' => $liveState])
@endpush
