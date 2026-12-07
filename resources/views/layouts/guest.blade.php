<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sign In') — SAMOSIR CARGO</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>

    <style>
        body {
            background: radial-gradient(circle at top left, #F8DCE8 0%, #FFF7FA 55%, #FFFFFF 100%);
            color: #49323D;
            font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;
        }
        .input-pastel {
            border: 1px solid #EAC5D5;
            border-radius: 0.75rem;
            background-color: #FFFFFF;
            color: #49323D;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }
        .input-pastel:focus {
            outline: none;
            border-color: #D875A0;
            box-shadow: 0 0 0 3px rgba(239, 167, 196, 0.35);
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4 sm:p-6">
    <div class="w-full max-w-md">
        <div class="text-center mb-6">
            <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-[#D875A0] text-white shadow-lg shadow-[#EFA7C4]/50 mb-3">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 17l2-7h14l2 7M5 10l2-5h10l2 5M2 19c2 1.2 4 1.2 6 0s4-1.2 6 0 4 1.2 6 0" />
                </svg>
            </div>
            <h1 class="text-2xl font-extrabold tracking-wide text-[#49323D]">SAMOSIR CARGO</h1>
            <p class="text-xs font-medium text-[#8C5B73] mt-1">Global Shipment Visibility &amp; Tracking Platform</p>
        </div>

        <div class="bg-white border border-[#F3D1DF] rounded-2xl shadow-xl shadow-[#EFA7C4]/25 p-6 sm:p-8">
            @if(session('success'))
                <div class="mb-4 p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium">
                    {{ session('success') }}
                </div>
            @endif

            @if($errors->any())
                <div class="mb-4 p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs">
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </div>
    </div>
</body>
</html>
