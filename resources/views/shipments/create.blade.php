@extends('layouts.app')

@section('title', 'Create Shipment')
@section('page_title', 'Create New Shipment')
@section('page_subtitle', 'Register a new cargo consignment with route, carrier, schedule, and items')

@section('content')
<div class="soft-card p-6 max-w-4xl">
    <form method="POST" action="{{ route('shipments.store') }}" class="space-y-6">
        @csrf

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-semibold mb-1.5">Shipment Number</label>
                <input type="text" name="shipment_number" value="{{ old('shipment_number', $suggestedNumber) }}" class="input-pastel w-full px-3.5 py-2.5 text-sm font-semibold" />
            </div>
            <div>
                <label class="block text-xs font-semibold mb-1.5">Reference / PO Number</label>
                <input type="text" name="reference_number" value="{{ old('reference_number') }}" placeholder="e.g. PO-NGT-9001" class="input-pastel w-full px-3.5 py-2.5 text-sm" />
            </div>
            <div>
                <label class="block text-xs font-semibold mb-1.5">Cargo Type *</label>
                <input type="text" name="cargo_type" value="{{ old('cargo_type') }}" required placeholder="e.g. Industrial Electronics" class="input-pastel w-full px-3.5 py-2.5 text-sm" />
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold mb-1.5">Customer *</label>
                <select name="customer_id" required class="input-pastel w-full px-3.5 py-2.5 text-sm">
                    <option value="">Select Customer</option>
                    @foreach($customers as $customer)
                        <option value="{{ $customer->id }}" @selected((string) old('customer_id') === (string) $customer->id)>
                            {{ $customer->name }} ({{ $customer->company_name ?? $customer->email }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold mb-1.5">Carrier *</label>
                <select name="carrier_id" required class="input-pastel w-full px-3.5 py-2.5 text-sm">
                    <option value="">Select Carrier</option>
                    @foreach($carriers as $carrier)
                        <option value="{{ $carrier->id }}" @selected((string) old('carrier_id') === (string) $carrier->id)>
                            {{ $carrier->name }} [{{ $carrier->mode }}]
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold mb-1.5">Origin Location *</label>
                <select name="origin_location_id" required class="input-pastel w-full px-3.5 py-2.5 text-sm">
                    <option value="">Select Origin</option>
                    @foreach($locations as $loc)
                        <option value="{{ $loc->id }}" @selected((string) old('origin_location_id') === (string) $loc->id)>
                            {{ $loc->code }} — {{ $loc->name }} ({{ $loc->city }}, {{ $loc->country_code }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold mb-1.5">Destination Location *</label>
                <select name="destination_location_id" required class="input-pastel w-full px-3.5 py-2.5 text-sm">
                    <option value="">Select Destination</option>
                    @foreach($locations as $loc)
                        <option value="{{ $loc->id }}" @selected((string) old('destination_location_id') === (string) $loc->id)>
                            {{ $loc->code }} — {{ $loc->name }} ({{ $loc->city }}, {{ $loc->country_code }})
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-4">
            <div>
                <label class="block text-xs font-semibold mb-1.5">Weight (kg) *</label>
                <input type="number" step="0.01" name="total_weight" value="{{ old('total_weight', '1000') }}" required class="input-pastel w-full px-3 py-2 text-sm" />
            </div>
            <div>
                <label class="block text-xs font-semibold mb-1.5">Volume (m³) *</label>
                <input type="number" step="0.001" name="total_volume" value="{{ old('total_volume', '10.0') }}" required class="input-pastel w-full px-3 py-2 text-sm" />
            </div>
            <div>
                <label class="block text-xs font-semibold mb-1.5">Expected Departure</label>
                <input type="datetime-local" name="expected_departure" value="{{ old('expected_departure', now()->addDay()->format('Y-m-d\TH:i')) }}" class="input-pastel w-full px-3 py-2 text-xs" />
            </div>
            <div>
                <label class="block text-xs font-semibold mb-1.5">Expected Arrival *</label>
                <input type="datetime-local" name="expected_arrival" value="{{ old('expected_arrival', now()->addDays(7)->format('Y-m-d\TH:i')) }}" required class="input-pastel w-full px-3 py-2 text-xs" />
            </div>
            <div>
                <label class="block text-xs font-semibold mb-1.5">Estimated Arrival (ETA)</label>
                <input type="datetime-local" name="estimated_arrival" value="{{ old('estimated_arrival') }}" class="input-pastel w-full px-3 py-2 text-xs" />
            </div>
        </div>

        <div>
            <label class="block text-xs font-semibold mb-1.5">Operational Notes</label>
            <textarea name="notes" rows="2" class="input-pastel w-full px-3.5 py-2 text-sm" placeholder="Handling instructions, container specs, incoterms...">{{ old('notes') }}</textarea>
        </div>

        <!-- Cargo Items Builder -->
        <div class="p-4 rounded-2xl bg-[#FFF7FA] border border-[#F3D1DF]">
            <div class="flex items-center justify-between mb-3">
                <div>
                    <h3 class="text-sm font-bold text-[#49323D]">Cargo Line Items</h3>
                    <p class="text-[11px] text-[#8C5B73]">Optional itemized cargo manifest stored in <code>shipment_items</code></p>
                </div>
                <button type="button" onclick="addCargoItem()" class="btn-secondary px-3 py-1.5 text-xs font-semibold cursor-pointer">+ Add Item</button>
            </div>
            <div id="items-container" class="space-y-2.5">
                <div class="grid grid-cols-1 sm:grid-cols-6 gap-2 items-center item-row">
                    <input type="text" name="items[0][sku]" placeholder="SKU" class="input-pastel px-2.5 py-2 text-xs" />
                    <input type="text" name="items[0][name]" placeholder="Item Name" class="input-pastel sm:col-span-2 px-2.5 py-2 text-xs" />
                    <input type="number" name="items[0][quantity]" value="1" min="1" placeholder="Qty" class="input-pastel px-2.5 py-2 text-xs" />
                    <input type="text" name="items[0][unit]" value="CRATE" placeholder="Unit" class="input-pastel px-2.5 py-2 text-xs" />
                    <input type="number" step="0.01" name="items[0][weight]" placeholder="Weight kg" class="input-pastel px-2.5 py-2 text-xs" />
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 pt-2">
            <a href="{{ route('shipments.index') }}" class="btn-secondary px-4 py-2.5 text-sm font-semibold">Cancel</a>
            <button type="submit" class="btn-primary px-6 py-2.5 text-sm font-semibold cursor-pointer">Save Shipment</button>
        </div>
    </form>
</div>

<script>
    let itemIndex = 1;
    function addCargoItem() {
        const container = document.getElementById('items-container');
        const row = document.createElement('div');
        row.className = 'grid grid-cols-1 sm:grid-cols-6 gap-2 items-center item-row';
        row.innerHTML = `
            <input type="text" name="items[${itemIndex}][sku]" placeholder="SKU" class="input-pastel px-2.5 py-2 text-xs" />
            <input type="text" name="items[${itemIndex}][name]" placeholder="Item Name" class="input-pastel sm:col-span-2 px-2.5 py-2 text-xs" />
            <input type="number" name="items[${itemIndex}][quantity]" value="1" min="1" placeholder="Qty" class="input-pastel px-2.5 py-2 text-xs" />
            <input type="text" name="items[${itemIndex}][unit]" value="PCS" placeholder="Unit" class="input-pastel px-2.5 py-2 text-xs" />
            <div class="flex gap-1">
                <input type="number" step="0.01" name="items[${itemIndex}][weight]" placeholder="Weight" class="input-pastel w-full px-2.5 py-2 text-xs" />
                <button type="button" onclick="this.closest('.item-row').remove()" class="px-2 py-1 rounded-lg bg-rose-100 text-rose-700 text-xs font-bold">&times;</button>
            </div>
        `;
        container.appendChild(row);
        itemIndex++;
    }
</script>
@endsection
