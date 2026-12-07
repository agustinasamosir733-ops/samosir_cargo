@extends('layouts.app')

@section('title', 'Shipment Exceptions')
@section('page_title', 'Shipment Exceptions')
@section('page_subtitle', 'Track, investigate, and resolve customs holds, weather disruptions, and cargo issues')

@section('content')
@php $canOperate = auth()->user()->isAdministrator() || auth()->user()->isOperator(); @endphp

<div class="grid grid-cols-1 {{ $canOperate ? 'xl:grid-cols-3' : '' }} gap-6">
    <div class="{{ $canOperate ? 'xl:col-span-2' : '' }} soft-card p-6">
        <form method="GET" action="{{ route('exceptions.index') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3 mb-5">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Shipment # or title..." class="input-pastel px-3 py-2 text-xs" />
            <select name="type" class="input-pastel px-3 py-2 text-xs">
                <option value="">All Exception Types</option>
                @foreach($types as $type)
                    <option value="{{ $type }}" @selected(request('type') === $type)>{{ str_replace('_', ' ', $type) }}</option>
                @endforeach
            </select>
            <select name="status" class="input-pastel px-3 py-2 text-xs">
                <option value="">All Statuses</option>
                @foreach($statuses as $st)
                    <option value="{{ $st }}" @selected(request('status') === $st)>{{ $st }}</option>
                @endforeach
            </select>
            <div class="flex gap-2">
                <button type="submit" class="btn-primary flex-1 py-2 text-xs font-semibold cursor-pointer">Filter</button>
                <a href="{{ route('exceptions.index') }}" class="btn-secondary px-3 py-2 text-xs font-semibold">Reset</a>
            </div>
        </form>

        <div class="space-y-4">
            @forelse($exceptions as $exc)
                <div class="p-4 rounded-2xl bg-[#FFF7FA] border border-[#F3D1DF] text-xs space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <a href="{{ route('shipments.show', $exc->shipment_id) }}" class="font-extrabold text-sm text-[#D875A0] hover:underline">
                                {{ $exc->shipment?->shipment_number }}
                            </a>
                            <span class="mx-1.5 text-[#8C5B73]">&bull;</span>
                            <span class="font-bold text-[#49323D]">{{ $exc->title }}</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <x-status-badge :value="$exc->severity" />
                            <x-status-badge :value="$exc->status" />
                        </div>
                    </div>

                    <div class="text-[#8C5B73]">
                        Type: <strong>{{ str_replace('_', ' ', $exc->type) }}</strong> &bull;
                        Detected: {{ $exc->detected_at?->format('d M Y H:i') }} by {{ $exc->reporter?->name ?? 'System' }}
                    </div>

                    <p class="text-[#49323D]">{{ $exc->description }}</p>

                    @if($exc->resolved_at)
                        <div class="p-2.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800">
                            <strong>Resolved {{ $exc->resolved_at->format('d M Y H:i') }}</strong> by {{ $exc->resolver?->name ?? 'Operator' }}:
                            {{ $exc->resolution_notes ?? 'Resolved.' }}
                        </div>
                    @endif

                    @if($canOperate && $exc->status !== 'RESOLVED')
                        <form method="POST" action="{{ route('exceptions.update', $exc) }}" class="pt-2 border-t border-[#F3D1DF] flex flex-wrap gap-2 items-center">
                            @csrf
                            @method('PATCH')
                            <select name="status" class="input-pastel px-2.5 py-1.5 text-xs">
                                <option value="INVESTIGATING" @selected($exc->status === 'INVESTIGATING')>INVESTIGATING</option>
                                <option value="RESOLVED">RESOLVED</option>
                            </select>
                            <input type="text" name="resolution_notes" placeholder="Resolution notes..." class="input-pastel flex-1 min-w-44 px-3 py-1.5 text-xs" />
                            <button type="submit" class="btn-primary px-3.5 py-1.5 text-xs font-semibold cursor-pointer">Update</button>
                        </form>
                    @endif
                </div>
            @empty
                <div class="py-10 text-center text-xs text-[#8C5B73]">No shipment exceptions match your filters.</div>
            @endforelse
        </div>

        <div class="mt-4">{{ $exceptions->links() }}</div>
    </div>

    @if($canOperate)
        <div class="soft-card p-6 h-fit">
            <h3 class="text-base font-bold text-[#49323D] mb-1">Log New Exception</h3>
            <p class="text-xs text-[#8C5B73] mb-4">Report an incident affecting an active shipment</p>

            <form method="POST" action="{{ route('exceptions.store') }}" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-semibold mb-1">Shipment *</label>
                    <select name="shipment_id" required class="input-pastel w-full px-3 py-2 text-xs">
                        <option value="">Select Shipment</option>
                        @foreach($shipments as $s)
                            <option value="{{ $s->id }}">{{ $s->shipment_number }} ({{ $s->status }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold mb-1">Type *</label>
                        <select name="type" required class="input-pastel w-full px-3 py-2 text-xs">
                            @foreach($types as $type)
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
                <div>
                    <label class="block text-xs font-semibold mb-1">Title *</label>
                    <input type="text" name="title" required placeholder="Short summary of exception" class="input-pastel w-full px-3 py-2 text-xs" />
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Revised ETA (Optional)</label>
                    <input type="datetime-local" name="estimated_arrival" class="input-pastel w-full px-3 py-2 text-xs" />
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Description *</label>
                    <textarea name="description" rows="3" required class="input-pastel w-full px-3 py-2 text-xs" placeholder="Detailed operational explanation..."></textarea>
                </div>
                <button type="submit" class="w-full py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold cursor-pointer">
                    Report Exception
                </button>
            </form>
        </div>
    @endif
</div>
@endsection
