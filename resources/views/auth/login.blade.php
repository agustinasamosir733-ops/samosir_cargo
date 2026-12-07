@extends('layouts.guest')

@section('title', 'Sign In')

@section('content')
<h2 class="text-lg font-bold text-[#49323D] mb-1">Welcome Back</h2>
<p class="text-xs text-[#8C5B73] mb-5">Sign in to manage shipments, tracking timelines, and logistics alerts.</p>

<form method="POST" action="{{ route('login.attempt') }}" class="space-y-4">
    @csrf
    <div>
        <label class="block text-xs font-semibold text-[#49323D] mb-1.5">Email Address</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus class="input-pastel w-full px-3.5 py-2.5 text-sm" placeholder="name@samosircargo.test" />
    </div>

    <div>
        <label class="block text-xs font-semibold text-[#49323D] mb-1.5">Password</label>
        <input id="password" type="password" name="password" required class="input-pastel w-full px-3.5 py-2.5 text-sm" placeholder="••••••••" />
    </div>

    <div class="flex items-center justify-between text-xs">
        <label class="inline-flex items-center gap-2 text-[#7B5266] cursor-pointer">
            <input type="checkbox" name="remember" class="rounded border-[#EFA7C4] text-[#D875A0]" />
            <span>Remember me</span>
        </label>
        <a href="{{ route('register') }}" class="font-semibold text-[#D875A0] hover:underline">Register Customer</a>
    </div>

    <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-[#D875A0] hover:bg-[#C45E8B] text-white font-semibold text-sm shadow-md shadow-[#EFA7C4]/50 transition-all cursor-pointer">
        Sign In
    </button>
</form>

<div class="mt-6 pt-5 border-t border-[#F8DCE8]">
    <div class="text-[11px] font-bold uppercase tracking-wider text-[#8C5B73] mb-2.5">Quick Demo Accounts (Password: <code class="px-1.5 py-0.5 rounded bg-[#FFF7FA] border border-[#F3D1DF]">password</code>)</div>
    <div class="grid grid-cols-3 gap-2">
        <button type="button" onclick="fillDemo('admin@samosircargo.test')" class="px-2.5 py-2 rounded-xl bg-[#F8DCE8] hover:bg-[#EFA7C4] text-[#49323D] text-xs font-semibold transition-colors cursor-pointer">
            Admin
        </button>
        <button type="button" onclick="fillDemo('operator@samosircargo.test')" class="px-2.5 py-2 rounded-xl bg-[#F8DCE8] hover:bg-[#EFA7C4] text-[#49323D] text-xs font-semibold transition-colors cursor-pointer">
            Operator
        </button>
        <button type="button" onclick="fillDemo('customer@samosircargo.test')" class="px-2.5 py-2 rounded-xl bg-[#F8DCE8] hover:bg-[#EFA7C4] text-[#49323D] text-xs font-semibold transition-colors cursor-pointer">
            Customer
        </button>
    </div>
</div>

<script>
    function fillDemo(email) {
        document.getElementById('email').value = email;
        document.getElementById('password').value = 'password';
    }
</script>
@endsection
