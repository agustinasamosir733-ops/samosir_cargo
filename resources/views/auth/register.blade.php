@extends('layouts.guest')

@section('title', 'Register Customer')

@section('content')
<h2 class="text-lg font-bold text-[#49323D] mb-1">Create Customer Account</h2>
<p class="text-xs text-[#8C5B73] mb-5">Track your global shipments, live routes, and ETA notifications.</p>

<form method="POST" action="{{ route('register.store') }}" class="space-y-3.5">
    @csrf
    <div>
        <label class="block text-xs font-semibold mb-1">Full Name</label>
        <input type="text" name="name" value="{{ old('name') }}" required class="input-pastel w-full px-3.5 py-2 text-sm" />
    </div>
    <div>
        <label class="block text-xs font-semibold mb-1">Email Address</label>
        <input type="email" name="email" value="{{ old('email') }}" required class="input-pastel w-full px-3.5 py-2 text-sm" />
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div>
            <label class="block text-xs font-semibold mb-1">Company Name</label>
            <input type="text" name="company_name" value="{{ old('company_name') }}" class="input-pastel w-full px-3.5 py-2 text-sm" />
        </div>
        <div>
            <label class="block text-xs font-semibold mb-1">Phone</label>
            <input type="text" name="phone" value="{{ old('phone') }}" class="input-pastel w-full px-3.5 py-2 text-sm" />
        </div>
    </div>
    <div>
        <label class="block text-xs font-semibold mb-1">Password</label>
        <input type="password" name="password" required class="input-pastel w-full px-3.5 py-2 text-sm" />
    </div>
    <div>
        <label class="block text-xs font-semibold mb-1">Confirm Password</label>
        <input type="password" name="password_confirmation" required class="input-pastel w-full px-3.5 py-2 text-sm" />
    </div>
    <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-[#D875A0] hover:bg-[#C45E8B] text-white font-semibold text-sm shadow-md shadow-[#EFA7C4]/50 transition-all cursor-pointer">
        Create Account
    </button>
</form>

<p class="mt-4 text-center text-xs text-[#7B5266]">
    Already registered? <a href="{{ route('login') }}" class="font-semibold text-[#D875A0] hover:underline">Sign In</a>
</p>
@endsection
