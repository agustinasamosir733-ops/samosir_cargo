@extends('layouts.app')

@section('title', 'Locations')
@section('page_title', 'Global Locations & Hubs')
@section('page_subtitle', 'Ports, airports, hubs, and warehouses with OpenStreetMap Nominatim geocoding')

@section('content')
<div class="soft-card p-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
        <h2 class="text-base font-bold text-[#49323D]">Global Network Map</h2>
        <span class="text-xs text-[#8C5B73]">{{ $allLocations->count() }} active coordinates plotted</span>
    </div>
    <div id="locations-map" class="w-full h-72 border border-[#F3D1DF]"></div>
</div>

<div class="grid grid-cols-1 {{ auth()->user()->isAdministrator() ? 'xl:grid-cols-3' : '' }} gap-6">
    <div class="{{ auth()->user()->isAdministrator() ? 'xl:col-span-2' : '' }} soft-card p-6">
        <form method="GET" action="{{ route('locations.index') }}" class="flex flex-wrap gap-3 mb-5">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search port, city, country, code..." class="input-pastel flex-1 min-w-48 px-3.5 py-2 text-xs" />
            <select name="type" class="input-pastel px-3 py-2 text-xs">
                <option value="">All Types</option>
                @foreach($types as $type)
                    <option value="{{ $type }}" @selected(request('type') === $type)>{{ $type }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn-primary px-4 py-2 text-xs font-semibold cursor-pointer">Filter</button>
        </form>

        <div class="overflow-x-auto rounded-xl border border-[#F3D1DF]">
            <table class="w-full text-left text-xs">
                <thead class="bg-[#F8DCE8]/70 text-[#49323D] uppercase">
                    <tr>
                        <th class="px-4 py-3">Location</th>
                        <th class="px-4 py-3">Code</th>
                        <th class="px-4 py-3">Type</th>
                        <th class="px-4 py-3">City / Country</th>
                        <th class="px-4 py-3">Coordinates</th>
                        @if(auth()->user()->isAdministrator())
                            <th class="px-4 py-3 text-right">Actions</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#F8DCE8]">
                    @foreach($locations as $loc)
                        <tr class="hover:bg-[#FFF7FA]">
                            <td class="px-4 py-3 font-bold">{{ $loc->name }}</td>
                            <td class="px-4 py-3 font-mono font-semibold">{{ $loc->code }}</td>
                            <td class="px-4 py-3"><span class="px-2 py-0.5 rounded-full bg-[#F8DCE8] font-semibold">{{ $loc->type }}</span></td>
                            <td class="px-4 py-3">{{ $loc->city }}, {{ $loc->country }} ({{ $loc->country_code }})</td>
                            <td class="px-4 py-3 font-mono text-[11px]">{{ number_format($loc->latitude, 4) }}, {{ number_format($loc->longitude, 4) }}</td>
                            @if(auth()->user()->isAdministrator())
                                <td class="px-4 py-3 text-right whitespace-nowrap space-x-1">
                                    <button type="button" onclick='editLocation(@json($loc))' class="px-2.5 py-1 rounded-lg bg-[#F8DCE8] hover:bg-[#EFA7C4] font-semibold cursor-pointer">Edit</button>
                                    <form method="POST" action="{{ route('locations.destroy', $loc) }}" class="inline-block" onsubmit="return confirm('Delete location {{ $loc->name }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 text-rose-700 font-semibold cursor-pointer">Delete</button>
                                    </form>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $locations->links() }}</div>
    </div>

    @if(auth()->user()->isAdministrator())
        <div class="soft-card p-6 h-fit space-y-4">
            <div>
                <h3 id="loc-form-title" class="text-base font-bold text-[#49323D]">Add Location Hub</h3>
                <p class="text-[11px] text-[#8C5B73]">Use Nominatim Geocoding to auto-fill coordinates</p>
            </div>

            <!-- External Geocoding Lookup -->
            <div class="p-3 rounded-xl bg-[#FFF7FA] border border-[#F3D1DF]">
                <label class="block text-[11px] font-bold text-[#8C5B73] mb-1">Geocode Lookup (External API)</label>
                <div class="flex gap-2">
                    <input id="geocode-query" type="text" placeholder="e.g. Port of Singapore" onkeydown="if(event.key==='Enter'){event.preventDefault();lookupGeocode();}" class="input-pastel flex-1 px-2.5 py-1.5 text-xs" />
                    <button id="geocode-btn" type="button" onclick="lookupGeocode()" class="btn-secondary px-3 py-1.5 text-xs font-semibold cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed">Find</button>
                </div>
                <div id="geocode-status" class="text-[11px] text-[#7B5266] mt-1.5"></div>
                <div id="geocode-results" class="mt-2 space-y-1 hidden"></div>
            </div>

            <form id="loc-form" method="POST" action="{{ route('locations.store') }}" class="space-y-3">
                @csrf
                <input type="hidden" name="_method" id="loc-method" value="POST" />

                <div>
                    <label class="block text-xs font-semibold mb-1">Location Name *</label>
                    <input id="l-name" type="text" name="name" required class="input-pastel w-full px-3 py-2 text-xs" />
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold mb-1">Code *</label>
                        <input id="l-code" type="text" name="code" required class="input-pastel w-full px-3 py-2 text-xs uppercase" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Type *</label>
                        <select id="l-type" name="type" required class="input-pastel w-full px-3 py-2 text-xs">
                            @foreach($types as $type)
                                <option value="{{ $type }}">{{ $type }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold mb-1">City *</label>
                        <input id="l-city" type="text" name="city" required class="input-pastel w-full px-3 py-2 text-xs" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Country *</label>
                        <input id="l-country" type="text" name="country" required class="input-pastel w-full px-3 py-2 text-xs" />
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold mb-1">Country Code (2) *</label>
                        <input id="l-cc" type="text" name="country_code" maxlength="2" required class="input-pastel w-full px-3 py-2 text-xs uppercase" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Timezone *</label>
                        <input id="l-tz" type="text" name="timezone" value="UTC" required class="input-pastel w-full px-3 py-2 text-xs" />
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold mb-1">Latitude *</label>
                        <input id="l-lat" type="number" step="0.0000001" name="latitude" required class="input-pastel w-full px-3 py-2 text-xs" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Longitude *</label>
                        <input id="l-lon" type="number" step="0.0000001" name="longitude" required class="input-pastel w-full px-3 py-2 text-xs" />
                    </div>
                </div>
                <label class="inline-flex items-center gap-2 text-xs font-semibold cursor-pointer">
                    <input id="l-active" type="checkbox" name="is_active" value="1" checked class="rounded border-[#EFA7C4]" />
                    <span>Active Hub</span>
                </label>

                <div class="flex gap-2 pt-2">
                    <button type="submit" class="btn-primary flex-1 py-2.5 text-xs font-semibold cursor-pointer">Save Location</button>
                    <button type="button" onclick="resetLocationForm()" class="btn-secondary px-3 py-2.5 text-xs font-semibold cursor-pointer">Reset</button>
                </div>
            </form>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (typeof L === 'undefined') return;
        const hubs = @json($allLocations);
        const map = L.map('locations-map').setView([10, 80], 2);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 18,
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);

        const bounds = [];
        hubs.forEach(loc => {
            if (loc.latitude && loc.longitude) {
                const p = [Number(loc.latitude), Number(loc.longitude)];
                bounds.push(p);
                L.circleMarker(p, { radius: 7, color: '#49323D', fillColor: '#D875A0', fillOpacity: 0.9, weight: 2 })
                    .addTo(map)
                    .bindPopup(`<strong>${loc.name} (${loc.code})</strong><br>${loc.type} &bull; ${loc.city}, ${loc.country}`);
            }
        });
        if (bounds.length) map.fitBounds(bounds, { padding: [25, 25] });
    });

    function applyGeocodeResult(item) {
        document.getElementById('l-lat').value = item.latitude;
        document.getElementById('l-lon').value = item.longitude;
        if (item.city) document.getElementById('l-city').value = item.city;
        if (item.country) document.getElementById('l-country').value = item.country;
        if (item.country_code) document.getElementById('l-cc').value = item.country_code;

        const statusEl = document.getElementById('geocode-status');
        statusEl.className = 'text-[11px] text-emerald-700 font-medium mt-1.5';
        statusEl.textContent = `Filled (${item.latitude}, ${item.longitude}): ${item.display_name}`;
    }

    async function lookupGeocode() {
        const q = document.getElementById('geocode-query').value.trim();
        const statusEl = document.getElementById('geocode-status');
        const resultsEl = document.getElementById('geocode-results');
        const btn = document.getElementById('geocode-btn');

        resultsEl.innerHTML = '';
        resultsEl.classList.add('hidden');

        if (!q) {
            statusEl.className = 'text-[11px] text-rose-600 font-medium mt-1.5';
            statusEl.textContent = 'Please enter a city, port, or terminal name.';
            return;
        }

        btn.disabled = true;
        btn.textContent = 'Searching...';
        statusEl.className = 'text-[11px] text-[#8C5B73] font-medium mt-1.5';
        statusEl.textContent = 'Searching Nominatim OpenStreetMap... please wait.';

        const controller = new AbortController();
        const timeoutId = setTimeout(() => controller.abort(), 20000);

        try {
            const res = await fetch(`{{ route('locations.geocode') }}?q=${encodeURIComponent(q)}`, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                signal: controller.signal
            });

            let json = null;
            try {
                json = await res.json();
            } catch (_) {
                json = null;
            }

            if (!res.ok || !json || !json.success || !json.results || !json.results.length) {
                statusEl.className = 'text-[11px] text-rose-600 font-medium mt-1.5';
                statusEl.textContent = (json && json.error)
                    ? json.error
                    : `Geocoding request failed (HTTP ${res.status}).`;
                return;
            }

            applyGeocodeResult(json.results[0]);

            if (json.results.length > 1) {
                resultsEl.classList.remove('hidden');
                json.results.forEach((item, idx) => {
                    const optionBtn = document.createElement('button');
                    optionBtn.type = 'button';
                    optionBtn.className = 'w-full text-left px-2.5 py-1.5 rounded-lg bg-white hover:bg-[#FCECF3] border border-[#F3D1DF] text-[11px] text-[#49323D] transition cursor-pointer';
                    optionBtn.textContent = `${idx === 0 ? '✓ ' : ''}${item.display_name} (${item.latitude}, ${item.longitude})`;
                    optionBtn.addEventListener('click', () => applyGeocodeResult(item));
                    resultsEl.appendChild(optionBtn);
                });
            }
        } catch (err) {
            statusEl.className = 'text-[11px] text-rose-600 font-medium mt-1.5';
            statusEl.textContent = err.name === 'AbortError'
                ? 'Geocoding request timed out. Please check your internet connection and try again.'
                : 'Unable to reach the geocoding service. Please check your connection and try again.';
        } finally {
            clearTimeout(timeoutId);
            btn.disabled = false;
            btn.textContent = 'Find';
        }
    }

    function editLocation(l) {
        document.getElementById('loc-form-title').textContent = 'Edit Location: ' + l.code;
        document.getElementById('loc-form').action = '/locations/' + l.id;
        document.getElementById('loc-method').value = 'PUT';
        document.getElementById('l-name').value = l.name;
        document.getElementById('l-code').value = l.code;
        document.getElementById('l-type').value = l.type;
        document.getElementById('l-city').value = l.city;
        document.getElementById('l-country').value = l.country;
        document.getElementById('l-cc').value = l.country_code;
        document.getElementById('l-tz').value = l.timezone;
        document.getElementById('l-lat').value = l.latitude;
        document.getElementById('l-lon').value = l.longitude;
        document.getElementById('l-active').checked = Boolean(l.is_active);
    }

    function resetLocationForm() {
        document.getElementById('loc-form-title').textContent = 'Add Location Hub';
        document.getElementById('loc-form').action = '{{ route('locations.store') }}';
        document.getElementById('loc-method').value = 'POST';
        document.getElementById('loc-form').reset();
    }
</script>
@endpush
