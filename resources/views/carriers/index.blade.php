@extends('layouts.app')

@section('title', 'Carriers')
@section('page_title', 'Logistics Carriers')
@section('page_subtitle', 'Manage sea, air, land, and multimodal freight partners')

@section('content')
<div class="grid grid-cols-1 {{ auth()->user()->isAdministrator() ? 'xl:grid-cols-3' : '' }} gap-6">
    <div class="{{ auth()->user()->isAdministrator() ? 'xl:col-span-2' : '' }} soft-card p-6">
        <form method="GET" action="{{ route('carriers.index') }}" class="flex flex-wrap gap-3 mb-5">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search carrier name or code..." class="input-pastel flex-1 min-w-48 px-3.5 py-2 text-xs" />
            <select name="mode" class="input-pastel px-3 py-2 text-xs">
                <option value="">All Modes</option>
                @foreach($modes as $mode)
                    <option value="{{ $mode }}" @selected(request('mode') === $mode)>{{ $mode }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn-primary px-4 py-2 text-xs font-semibold cursor-pointer">Filter</button>
        </form>

        <div class="overflow-x-auto rounded-xl border border-[#F3D1DF]">
            <table class="w-full text-left text-xs">
                <thead class="bg-[#F8DCE8]/70 text-[#49323D] uppercase">
                    <tr>
                        <th class="px-4 py-3">Carrier</th>
                        <th class="px-4 py-3">Code</th>
                        <th class="px-4 py-3">Mode</th>
                        <th class="px-4 py-3">Contact</th>
                        <th class="px-4 py-3">Shipments</th>
                        <th class="px-4 py-3">Status</th>
                        @if(auth()->user()->isAdministrator())
                            <th class="px-4 py-3 text-right">Actions</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#F8DCE8]">
                    @foreach($carriers as $carrier)
                        <tr class="hover:bg-[#FFF7FA]">
                            <td class="px-4 py-3 font-bold text-[#49323D]">{{ $carrier->name }}</td>
                            <td class="px-4 py-3 font-mono font-semibold">{{ $carrier->code }}</td>
                            <td class="px-4 py-3"><span class="px-2 py-0.5 rounded-full bg-[#F8DCE8] text-[#49323D] font-semibold">{{ $carrier->mode }}</span></td>
                            <td class="px-4 py-3">
                                <div>{{ $carrier->contact_email ?? '-' }}</div>
                                <div class="text-[11px] text-[#8C5B73]">{{ $carrier->contact_phone ?? '' }}</div>
                            </td>
                            <td class="px-4 py-3 font-bold">{{ $carrier->shipments_count }}</td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $carrier->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-600' }}">
                                    {{ $carrier->is_active ? 'ACTIVE' : 'INACTIVE' }}
                                </span>
                            </td>
                            @if(auth()->user()->isAdministrator())
                                <td class="px-4 py-3 text-right whitespace-nowrap space-x-1">
                                    <button type="button" onclick='editCarrier(@json($carrier))' class="px-2.5 py-1 rounded-lg bg-[#F8DCE8] hover:bg-[#EFA7C4] font-semibold cursor-pointer">Edit</button>
                                    <form method="POST" action="{{ route('carriers.destroy', $carrier) }}" class="inline-block" onsubmit="return confirm('Delete carrier {{ $carrier->name }}?');">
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
        <div class="mt-4">{{ $carriers->links() }}</div>
    </div>

    @if(auth()->user()->isAdministrator())
        <div class="soft-card p-6 h-fit">
            <h3 id="carrier-form-title" class="text-base font-bold text-[#49323D] mb-4">Add New Carrier</h3>
            <form id="carrier-form" method="POST" action="{{ route('carriers.store') }}" class="space-y-3">
                @csrf
                <input type="hidden" name="_method" id="carrier-method" value="POST" />

                <div>
                    <label class="block text-xs font-semibold mb-1">Carrier Name *</label>
                    <input id="c-name" type="text" name="name" required class="input-pastel w-full px-3 py-2 text-xs" />
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold mb-1">Code *</label>
                        <input id="c-code" type="text" name="code" required class="input-pastel w-full px-3 py-2 text-xs uppercase" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Mode *</label>
                        <select id="c-mode" name="mode" required class="input-pastel w-full px-3 py-2 text-xs">
                            @foreach($modes as $mode)
                                <option value="{{ $mode }}">{{ $mode }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Contact Email</label>
                    <input id="c-email" type="email" name="contact_email" class="input-pastel w-full px-3 py-2 text-xs" />
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Contact Phone</label>
                    <input id="c-phone" type="text" name="contact_phone" class="input-pastel w-full px-3 py-2 text-xs" />
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Tracking URL Template</label>
                    <input id="c-url" type="text" name="tracking_url_template" placeholder="https://carrier.com/track/{tracking_number}" class="input-pastel w-full px-3 py-2 text-xs" />
                </div>
                <label class="inline-flex items-center gap-2 text-xs font-semibold cursor-pointer">
                    <input id="c-active" type="checkbox" name="is_active" value="1" checked class="rounded border-[#EFA7C4]" />
                    <span>Active Partner</span>
                </label>

                <div class="flex gap-2 pt-2">
                    <button type="submit" class="btn-primary flex-1 py-2.5 text-xs font-semibold cursor-pointer">Save Carrier</button>
                    <button type="button" onclick="resetCarrierForm()" class="btn-secondary px-3 py-2.5 text-xs font-semibold cursor-pointer">Reset</button>
                </div>
            </form>
        </div>

        <script>
            function editCarrier(c) {
                document.getElementById('carrier-form-title').textContent = 'Edit Carrier: ' + c.name;
                document.getElementById('carrier-form').action = '/carriers/' + c.id;
                document.getElementById('carrier-method').value = 'PUT';
                document.getElementById('c-name').value = c.name;
                document.getElementById('c-code').value = c.code;
                document.getElementById('c-mode').value = c.mode;
                document.getElementById('c-email').value = c.contact_email ?? '';
                document.getElementById('c-phone').value = c.contact_phone ?? '';
                document.getElementById('c-url').value = c.tracking_url_template ?? '';
                document.getElementById('c-active').checked = Boolean(c.is_active);
            }
            function resetCarrierForm() {
                document.getElementById('carrier-form-title').textContent = 'Add New Carrier';
                document.getElementById('carrier-form').action = '{{ route('carriers.store') }}';
                document.getElementById('carrier-method').value = 'POST';
                document.getElementById('carrier-form').reset();
            }
        </script>
    @endif
</div>
@endsection
