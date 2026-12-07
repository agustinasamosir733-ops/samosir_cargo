@extends('layouts.app')

@section('title', 'Notifications')
@section('page_title', 'Notifications Center')
@section('page_subtitle', 'Real-time shipment status updates, delay warnings, and exception alerts')

@section('content')
<div class="soft-card p-6">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
        <div>
            <h2 class="text-base font-bold text-[#49323D]">Your Inbox</h2>
            <p class="text-xs text-[#8C5B73]">{{ $unreadCount }} unread notification(s)</p>
        </div>
        @if($unreadCount > 0)
            <form method="POST" action="{{ route('notifications.read-all') }}">
                @csrf
                <button type="submit" class="btn-primary px-4 py-2 text-xs font-semibold cursor-pointer">Mark All as Read</button>
            </form>
        @endif
    </div>

    <div class="space-y-3">
        @forelse($notifications as $notif)
            <div class="p-4 rounded-2xl border transition-colors {{ $notif->read_at ? 'bg-white border-[#F3D1DF]' : 'bg-[#FFF7FA] border-[#D875A0]/60 shadow-xs' }}">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <div class="flex items-center gap-2">
                            @if(!$notif->read_at)
                                <span class="w-2 h-2 rounded-full bg-[#D875A0]"></span>
                            @endif
                            <span class="text-sm font-bold text-[#49323D]">{{ $notif->title }}</span>
                            <span class="px-2 py-0.5 rounded-full bg-[#F8DCE8] text-[10px] font-bold text-[#49323D]">{{ str_replace('_', ' ', $notif->type) }}</span>
                        </div>
                        <p class="text-xs text-[#49323D]/85 mt-1">{{ $notif->message }}</p>
                        <div class="text-[11px] text-[#8C5B73] mt-1.5 flex items-center gap-3">
                            <span>{{ $notif->created_at?->diffForHumans() }}</span>
                            @if($notif->shipment)
                                <a href="{{ route('shipments.show', $notif->shipment_id) }}" class="font-bold text-[#D875A0] hover:underline">
                                    View {{ $notif->shipment->shipment_number }} &rarr;
                                </a>
                            @endif
                        </div>
                    </div>

                    @if(!$notif->read_at)
                        <form method="POST" action="{{ route('notifications.read', $notif) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn-secondary px-3 py-1.5 text-xs font-semibold cursor-pointer shrink-0">Mark Read</button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <div class="py-12 text-center text-xs text-[#8C5B73]">You have no notifications yet.</div>
        @endforelse
    </div>

    <div class="mt-4">{{ $notifications->links() }}</div>
</div>
@endsection
