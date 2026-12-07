@extends('layouts.app')

@section('title', 'Audit Logs')
@section('page_title', 'Security & Operational Audit Logs')
@section('page_subtitle', 'Immutable record of authentication, shipment lifecycle changes, exceptions, and configuration updates')

@section('content')
<div class="soft-card p-6">
    <form method="GET" action="{{ route('audit-logs.index') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3 mb-5">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Search actor or action..." class="input-pastel px-3 py-2 text-xs" />
        <select name="action" class="input-pastel px-3 py-2 text-xs">
            <option value="">All Actions</option>
            @foreach($actions as $action)
                <option value="{{ $action }}" @selected(request('action') === $action)>{{ $action }}</option>
            @endforeach
        </select>
        <select name="entity_type" class="input-pastel px-3 py-2 text-xs">
            <option value="">All Entities</option>
            @foreach($entityTypes as $et)
                <option value="{{ $et }}" @selected(request('entity_type') === $et)>{{ $et }}</option>
            @endforeach
        </select>
        <div class="flex gap-2">
            <button type="submit" class="btn-primary flex-1 py-2 text-xs font-semibold cursor-pointer">Filter</button>
            <a href="{{ route('audit-logs.index') }}" class="btn-secondary px-3 py-2 text-xs font-semibold">Reset</a>
        </div>
    </form>

    <div class="overflow-x-auto rounded-xl border border-[#F3D1DF]">
        <table class="w-full text-left text-xs">
            <thead class="bg-[#F8DCE8]/70 uppercase text-[#49323D]">
                <tr>
                    <th class="px-4 py-3">Timestamp</th>
                    <th class="px-4 py-3">Actor</th>
                    <th class="px-4 py-3">Action</th>
                    <th class="px-4 py-3">Entity</th>
                    <th class="px-4 py-3">Changes</th>
                    <th class="px-4 py-3">IP Address</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#F8DCE8]">
                @forelse($logs as $log)
                    <tr class="hover:bg-[#FFF7FA]">
                        <td class="px-4 py-3 whitespace-nowrap">{{ $log->created_at?->format('d M Y H:i:s') }}</td>
                        <td class="px-4 py-3">
                            <div class="font-bold">{{ $log->user?->name ?? 'System' }}</div>
                            <div class="text-[10px] text-[#8C5B73]">{{ $log->user?->role ?? '' }}</div>
                        </td>
                        <td class="px-4 py-3"><span class="px-2 py-0.5 rounded-full bg-[#F8DCE8] font-bold">{{ $log->action }}</span></td>
                        <td class="px-4 py-3 font-mono">{{ $log->entity_type }} #{{ $log->entity_id ?? '-' }}</td>
                        <td class="px-4 py-3 max-w-xs truncate font-mono text-[11px] text-[#7B5266]">
                            {{ $log->new_values ? json_encode($log->new_values) : '-' }}
                        </td>
                        <td class="px-4 py-3 font-mono text-[11px]">{{ $log->ip_address ?? '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-[#8C5B73]">No audit log entries recorded.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $logs->links() }}</div>
</div>
@endsection
