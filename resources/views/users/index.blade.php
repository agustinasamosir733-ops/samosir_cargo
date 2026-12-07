@extends('layouts.app')

@section('title', 'Users')
@section('page_title', 'User & Role Management')
@section('page_subtitle', 'Administrator console for managing accounts, roles, and active status')

@section('content')
<div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
    <div class="xl:col-span-2 soft-card p-6">
        <form method="GET" action="{{ route('users.index') }}" class="flex flex-wrap gap-3 mb-5">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search name, email, company..." class="input-pastel flex-1 min-w-48 px-3.5 py-2 text-xs" />
            <select name="role" class="input-pastel px-3 py-2 text-xs">
                <option value="">All Roles</option>
                @foreach($roles as $role)
                    <option value="{{ $role }}" @selected(request('role') === $role)>{{ str_replace('_', ' ', $role) }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn-primary px-4 py-2 text-xs font-semibold cursor-pointer">Filter</button>
        </form>

        <div class="overflow-x-auto rounded-xl border border-[#F3D1DF]">
            <table class="w-full text-left text-xs">
                <thead class="bg-[#F8DCE8]/70 uppercase text-[#49323D]">
                    <tr>
                        <th class="px-4 py-3">User</th>
                        <th class="px-4 py-3">Role</th>
                        <th class="px-4 py-3">Company / Phone</th>
                        <th class="px-4 py-3">Shipments</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Edit</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#F8DCE8]">
                    @foreach($users as $u)
                        <tr class="hover:bg-[#FFF7FA]">
                            <td class="px-4 py-3">
                                <div class="font-bold text-[#49323D]">{{ $u->name }}</div>
                                <div class="text-[11px] text-[#8C5B73]">{{ $u->email }}</div>
                            </td>
                            <td class="px-4 py-3"><x-status-badge :value="$u->role" /></td>
                            <td class="px-4 py-3">
                                <div>{{ $u->company_name ?? '-' }}</div>
                                <div class="text-[11px] text-[#8C5B73]">{{ $u->phone ?? '' }}</div>
                            </td>
                            <td class="px-4 py-3 font-bold">{{ $u->shipments_count }}</td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $u->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                    {{ $u->is_active ? 'ACTIVE' : 'INACTIVE' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <button type="button" onclick='editUser(@json($u))' class="px-2.5 py-1 rounded-lg bg-[#F8DCE8] hover:bg-[#EFA7C4] font-semibold cursor-pointer">Edit</button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $users->links() }}</div>
    </div>

    <div class="soft-card p-6 h-fit">
        <h3 id="user-form-title" class="text-base font-bold text-[#49323D] mb-4">Create User</h3>
        <form id="user-form" method="POST" action="{{ route('users.store') }}" class="space-y-3">
            @csrf
            <input type="hidden" name="_method" id="user-method" value="POST" />

            <div>
                <label class="block text-xs font-semibold mb-1">Full Name *</label>
                <input id="u-name" type="text" name="name" required class="input-pastel w-full px-3 py-2 text-xs" />
            </div>
            <div id="u-email-wrap">
                <label class="block text-xs font-semibold mb-1">Email *</label>
                <input id="u-email" type="email" name="email" required class="input-pastel w-full px-3 py-2 text-xs" />
            </div>
            <div id="u-pass-wrap">
                <label class="block text-xs font-semibold mb-1">Password *</label>
                <input id="u-password" type="password" name="password" required class="input-pastel w-full px-3 py-2 text-xs" />
            </div>
            <div>
                <label class="block text-xs font-semibold mb-1">Role *</label>
                <select id="u-role" name="role" required class="input-pastel w-full px-3 py-2 text-xs">
                    @foreach($roles as $role)
                        <option value="{{ $role }}">{{ str_replace('_', ' ', $role) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold mb-1">Company</label>
                <input id="u-company" type="text" name="company_name" class="input-pastel w-full px-3 py-2 text-xs" />
            </div>
            <div>
                <label class="block text-xs font-semibold mb-1">Phone</label>
                <input id="u-phone" type="text" name="phone" class="input-pastel w-full px-3 py-2 text-xs" />
            </div>
            <label class="inline-flex items-center gap-2 text-xs font-semibold cursor-pointer">
                <input id="u-active" type="checkbox" name="is_active" value="1" checked class="rounded border-[#EFA7C4]" />
                <span>Account Active</span>
            </label>

            <div class="flex gap-2 pt-2">
                <button type="submit" class="btn-primary flex-1 py-2.5 text-xs font-semibold cursor-pointer">Save User</button>
                <button type="button" onclick="resetUserForm()" class="btn-secondary px-3 py-2.5 text-xs font-semibold cursor-pointer">Reset</button>
            </div>
        </form>
    </div>
</div>

<script>
    function editUser(u) {
        document.getElementById('user-form-title').textContent = 'Edit User: ' + u.name;
        document.getElementById('user-form').action = '/users/' + u.id;
        document.getElementById('user-method').value = 'PUT';
        document.getElementById('u-name').value = u.name;
        document.getElementById('u-email-wrap').classList.add('hidden');
        document.getElementById('u-email').required = false;
        document.getElementById('u-pass-wrap').classList.add('hidden');
        document.getElementById('u-password').required = false;
        document.getElementById('u-role').value = u.role;
        document.getElementById('u-company').value = u.company_name ?? '';
        document.getElementById('u-phone').value = u.phone ?? '';
        document.getElementById('u-active').checked = Boolean(u.is_active);
    }
    function resetUserForm() {
        document.getElementById('user-form-title').textContent = 'Create User';
        document.getElementById('user-form').action = '{{ route('users.store') }}';
        document.getElementById('user-method').value = 'POST';
        document.getElementById('u-email-wrap').classList.remove('hidden');
        document.getElementById('u-email').required = true;
        document.getElementById('u-pass-wrap').classList.remove('hidden');
        document.getElementById('u-password').required = true;
        document.getElementById('user-form').reset();
    }
</script>
@endsection
