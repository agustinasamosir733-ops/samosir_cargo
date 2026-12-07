@extends('layouts.app')

@section('title', 'Edit ' . $shipment->shipment_number)
@section('page_title', 'Edit Shipment ' . $shipment->shipment_number)
@section('page_subtitle', 'Update consignment route, schedule, ETA, and cargo details')

@section('content')
<div class="soft-card p-6 max-w-4xl">
    <div class="mb-4 p-3 rounded-xl bg-[#FFF7FA] border border-[#F3D1DF] flex items-center justify-between text-xs">
        <span>Current Lifecycle Status: <x-status-badge :value="$shipment->status" class="ml-1" /></span>
        <span class="text-[#8C5B73]">Status transitions are controlled via the Tracking Timeline.</span>
    </div>

    <form method="POST" action="{{ route('shipments.update', $shipment) }}" class="space-y-5">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-semibold mb-1.5">Shipment Number</label>
                <input type="text" value="{{ $shipment->shipment_number }}" disabled class="input-pastel w-full px-3.5 py-2.5 text-sm bg-gray-50 font-semibold" />
            </div>
            <div>
                <label class="block text-xs font-semibold mb-1.5">Reference Number</label>
                <input type="text" name="reference_number" value="{{ old('reference_number', $shipment->reference_number) }}" class="input-pastel w-full px-3.5 py-2.5 text-sm" />
            </div>
            <div>
                <label class="block text-xs font-semibold mb-1.5">Cargo Type *</label>
                <input type="text" name="cargo_type" value="{{ old('cargo_type', $shipment->cargo_type) }}" required class="input-pastel w-full px-3.5 py-2.5 text-sm" />
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold mb-1.5">Customer *</label>
                <select name="customer_id" required class="input-pastel w-full px-3.5 py-2.5 text-sm">
                    @foreach($customers as $customer)
                        <option value="{{ $customer->id }}" @selected((int) old('customer_id', $shipment->customer_id) === $customer->id)>
                            {{ $customer->name }} ({{ $customer->company_name ?? $customer->email }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold mb-1.5">Carrier *</label>
                <select name="carrier_id" required class="input-pastel w-full px-3.5 py-2.5 text-sm">
                    @foreach($carriers as $carrier)
                        <option value="{{ $carrier->id }}" @selected((int) old('carrier_id', $shipment->carrier_id) === $carrier->id)>
                            {{ $carrier->name }} [{{ $carrier->mode }}]
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold mb-1.5">Origin *</label>
                <select name="origin_location_id" required class="input-pastel w-full px-3.5 py-2.5 text-sm">
                    @foreach($locations as $loc)
                        <option value="{{ $loc->id }}" @selected((int) old('origin_location_id', $shipment->origin_location_id) === $loc->id)>
                            {{ $loc->code }} — {{ $loc->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold mb-1.5">Destination *</label>
                <select name="destination_location_id" required class="input-pastel w-full px-3.5 py-2.5 text-sm">
                    @foreach($locations as $loc)
                        <option value="{{ $loc->id }}" @selected((int) old('destination_location_id', $shipment->destination_location_id) === $loc->id)>
                            {{ $loc->code }} — {{ $loc->name }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-4">
            <div>
                <label class="block text-xs font-semibold mb-1.5">Weight (kg) *</label>
                <input type="number" step="0.01" name="total_weight" value="{{ old('total_weight', $shipment->total_weight) }}" required class="input-pastel w-full px-3 py-2 text-sm" />
            </div>
            <div>
                <label class="block text-xs font-semibold mb-1.5">Volume (m³) *</label>
                <input type="number" step="0.001" name="total_volume" value="{{ old('total_volume', $shipment->total_volume) }}" required class="input-pastel w-full px-3 py-2 text-sm" />
            </div>
            <div>
                <label class="block text-xs font-semibold mb-1.5">Expected Departure</label>
                <input type="datetime-local" name="expected_departure" value="{{ old('expected_departure', $shipment->expected_departure?->format('Y-m-d\TH:i')) }}" class="input-pastel w-full px-3 py-2 text-xs" />
            </div>
            <div>
                <label class="block text-xs font-semibold mb-1.5">Expected Arrival *</label>
                <input type="datetime-local" name="expected_arrival" value="{{ old('expected_arrival', $shipment->expected_arrival?->format('Y-m-d\TH:i')) }}" required class="input-pastel w-full px-3 py-2 text-xs" />
            </div>
            <div>
                <label class="block text-xs font-semibold mb-1.5">Estimated Arrival (ETA)</label>
                <input type="datetime-local" name="estimated_arrival" value="{{ old('estimated_arrival', $shipment->estimated_arrival?->format('Y-m-d\TH:i')) }}" class="input-pastel w-full px-3 py-2 text-xs" />
            </div>
        </div>

        <div>
            <label class="block text-xs font-semibold mb-1.5">Delay Reason (if delayed)</label>
            <input type="text" name="delay_reason" value="{{ old('delay_reason', $shipment->delay_reason) }}" class="input-pastel w-full px-3.5 py-2 text-sm" />
        </div>

        <div>
            <label class="block text-xs font-semibold mb-1.5">Notes</label>
            <textarea name="notes" rows="2" class="input-pastel w-full px-3.5 py-2 text-sm">{{ old('notes', $shipment->notes) }}</textarea>
        </div>

        <div class="flex items-center justify-end gap-3 pt-2">
            <a href="{{ route('shipments.show', $shipment) }}" class="btn-secondary px-4 py-2.5 text-sm font-semibold">Cancel</a>
            <button type="submit" class="btn-primary px-6 py-2.5 text-sm font-semibold cursor-pointer">Update Shipment</button>
        </div>
    </form>
</div>
@endsection
