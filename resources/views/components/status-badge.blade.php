@props(['value', 'type' => 'status'])

@php
    $val = strtoupper((string) $value);
    $classes = match ($val) {
        'CREATED' => 'bg-slate-100 text-slate-700 border-slate-300',
        'BOOKED' => 'bg-purple-100 text-purple-800 border-purple-200',
        'PICKED_UP' => 'bg-amber-100 text-amber-800 border-amber-200',
        'IN_TRANSIT' => 'bg-[#F8DCE8] text-[#9E3967] border-[#EFA7C4]',
        'INVESTIGATING', 'MEDIUM' => 'bg-orange-100 text-orange-800 border-orange-200',
        'DELIVERED', 'RESOLVED', 'GPS_REALTIME' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
        'SIMULATION' => 'bg-amber-50 text-amber-800 border-amber-300',
        'LOW' => 'bg-sky-100 text-sky-800 border-sky-200',
        'HIGH', 'OPEN' => 'bg-rose-100 text-rose-800 border-rose-200',
        default => 'bg-gray-100 text-gray-700 border-gray-200',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold border {$classes}"]) }}>
    {{ str_replace('_', ' ', $val) }}
</span>
