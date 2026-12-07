<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — SAMOSIR CARGO</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                    },
                    colors: {
                        pastel: {
                            primary: '#EFA7C4',
                            secondary: '#F8DCE8',
                            bg: '#FFF7FA',
                            accent: '#D875A0',
                            text: '#49323D',
                        }
                    }
                }
            }
        }
    </script>

    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>

    <style>
        body {
            background-color: #FFF7FA;
            color: #49323D;
            font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;
        }
        .soft-card {
            background: #FFFFFF;
            border: 1px solid #F3D1DF;
            border-radius: 1rem;
            box-shadow: 0 4px 20px -4px rgba(216, 117, 160, 0.10);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .soft-card-hover:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 26px -6px rgba(216, 117, 160, 0.20);
        }
        .btn-primary {
            background-color: #D875A0;
            color: #FFFFFF;
            border-radius: 0.75rem;
            transition: all 0.2s ease;
        }
        .btn-primary:hover {
            background-color: #C45E8B;
            transform: translateY(-1px);
            box-shadow: 0 6px 16px -4px rgba(216, 117, 160, 0.45);
        }
        .btn-secondary {
            background-color: #F8DCE8;
            color: #49323D;
            border-radius: 0.75rem;
            transition: all 0.2s ease;
        }
        .btn-secondary:hover {
            background-color: #EFA7C4;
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
        .sidebar-link {
            transition: all 0.18s ease;
        }
        .sidebar-link:hover {
            background-color: rgba(255, 255, 255, 0.65);
            transform: translateX(2px);
        }
        .sidebar-link-active {
            background-color: #D875A0;
            color: #FFFFFF !important;
            box-shadow: 0 6px 14px -4px rgba(216, 117, 160, 0.55);
        }
        .leaflet-container {
            border-radius: 0.85rem;
            z-index: 10;
        }
    </style>
    @stack('styles')
</head>
<body class="min-h-screen antialiased">
@php
    $authUser = auth()->user();
    $unreadNotifications = $authUser
        ? \App\Models\Notification::where('user_id', $authUser->id)->whereNull('read_at')->count()
        : 0;
@endphp

<div class="min-h-screen flex bg-[#FFF7FA]">
    <!-- Mobile Sidebar Backdrop -->
    <div id="sidebar-backdrop" class="fixed inset-0 z-30 bg-[#49323D]/30 backdrop-blur-xs hidden lg:hidden" onclick="toggleSidebar()"></div>

    <!-- Sidebar (Pink Pastel Theme) -->
    <aside id="app-sidebar" class="fixed inset-y-0 left-0 z-40 w-68 transform -translate-x-full lg:translate-x-0 lg:static lg:inset-auto transition-transform duration-200 ease-out flex flex-col bg-[#F8DCE8] border-r border-[#EFA7C4]/70 shadow-sm shrink-0">
        <!-- Brand Logo -->
        <div class="px-5 py-5 border-b border-[#EFA7C4]/60 flex items-center justify-between">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3 group">
                <div class="w-10 h-10 rounded-xl bg-[#D875A0] text-white flex items-center justify-center shadow-sm group-hover:scale-105 transition-transform">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 17l2-7h14l2 7M5 10l2-5h10l2 5M2 19c2 1.2 4 1.2 6 0s4-1.2 6 0 4 1.2 6 0" />
                    </svg>
                </div>
                <div>
                    <div class="text-sm font-extrabold tracking-wide text-[#49323D]">SAMOSIR CARGO</div>
                    <div class="text-[11px] font-medium text-[#7B5266]">Global Visibility Platform</div>
                </div>
            </a>
            <button type="button" onclick="toggleSidebar()" class="lg:hidden p-1.5 rounded-lg text-[#49323D] hover:bg-white/60">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <!-- Navigation Menu (12 Items) -->
        <nav class="flex-1 overflow-y-auto px-3.5 py-4 space-y-1 text-sm font-medium">
            <a href="{{ route('dashboard') }}" class="sidebar-link flex items-center gap-3 px-3.5 py-2.5 rounded-xl {{ request()->routeIs('dashboard') ? 'sidebar-link-active' : 'text-[#49323D]' }}">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                <span>Dashboard</span>
            </a>

            <a href="{{ route('shipments.index') }}" class="sidebar-link flex items-center gap-3 px-3.5 py-2.5 rounded-xl {{ request()->routeIs('shipments.*') ? 'sidebar-link-active' : 'text-[#49323D]' }}">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                <span>Shipments</span>
            </a>

            <a href="{{ route('tracking.index') }}" class="sidebar-link flex items-center gap-3 px-3.5 py-2.5 rounded-xl {{ request()->routeIs('tracking.*') ? 'sidebar-link-active' : 'text-[#49323D]' }}">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/></svg>
                <span>Tracking</span>
            </a>

            @if($authUser && ($authUser->isAdministrator() || $authUser->isOperator()))
                <a href="{{ route('carriers.index') }}" class="sidebar-link flex items-center gap-3 px-3.5 py-2.5 rounded-xl {{ request()->routeIs('carriers.*') ? 'sidebar-link-active' : 'text-[#49323D]' }}">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0"/></svg>
                    <span>Carriers</span>
                </a>

                <a href="{{ route('locations.index') }}" class="sidebar-link flex items-center gap-3 px-3.5 py-2.5 rounded-xl {{ request()->routeIs('locations.*') ? 'sidebar-link-active' : 'text-[#49323D]' }}">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <span>Locations</span>
                </a>
            @endif

            <a href="{{ route('exceptions.index') }}" class="sidebar-link flex items-center gap-3 px-3.5 py-2.5 rounded-xl {{ request()->routeIs('exceptions.*') ? 'sidebar-link-active' : 'text-[#49323D]' }}">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                <span>Shipment Exceptions</span>
            </a>

            <a href="{{ route('notifications.index') }}" class="sidebar-link flex items-center justify-between px-3.5 py-2.5 rounded-xl {{ request()->routeIs('notifications.*') ? 'sidebar-link-active' : 'text-[#49323D]' }}">
                <span class="flex items-center gap-3">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                    <span>Notifications</span>
                </span>
                @if($unreadNotifications > 0)
                    <span class="px-2 py-0.5 text-[11px] font-bold rounded-full {{ request()->routeIs('notifications.*') ? 'bg-white text-[#D875A0]' : 'bg-[#D875A0] text-white' }}">
                        {{ $unreadNotifications }}
                    </span>
                @endif
            </a>

            @if($authUser && ($authUser->isAdministrator() || $authUser->isOperator()))
                <a href="{{ route('reports.index') }}" class="sidebar-link flex items-center gap-3 px-3.5 py-2.5 rounded-xl {{ request()->routeIs('reports.*') ? 'sidebar-link-active' : 'text-[#49323D]' }}">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                    <span>Reports</span>
                </a>
            @endif

            @if($authUser && $authUser->isAdministrator())
                <div class="pt-3 pb-1 px-3 text-[11px] font-bold uppercase tracking-wider text-[#8C5B73]">Administration</div>

                <a href="{{ route('users.index') }}" class="sidebar-link flex items-center gap-3 px-3.5 py-2.5 rounded-xl {{ request()->routeIs('users.*') ? 'sidebar-link-active' : 'text-[#49323D]' }}">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                    <span>Users</span>
                </a>

                <a href="{{ route('audit-logs.index') }}" class="sidebar-link flex items-center gap-3 px-3.5 py-2.5 rounded-xl {{ request()->routeIs('audit-logs.*') ? 'sidebar-link-active' : 'text-[#49323D]' }}">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span>Audit Logs</span>
                </a>

                <a href="{{ route('settings.index') }}" class="sidebar-link flex items-center gap-3 px-3.5 py-2.5 rounded-xl {{ request()->routeIs('settings.*') ? 'sidebar-link-active' : 'text-[#49323D]' }}">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <span>Settings</span>
                </a>
            @endif
        </nav>

        <!-- User Footer & Logout -->
        <div class="p-3.5 border-t border-[#EFA7C4]/60 bg-[#F4CEE0]/70">
            @if($authUser)
                <div class="mb-2.5 px-2.5 py-2 rounded-xl bg-white/75 border border-[#EFA7C4]/60">
                    <div class="text-xs font-bold text-[#49323D] truncate">{{ $authUser->name }}</div>
                    <div class="text-[11px] text-[#7B5266] truncate">{{ $authUser->email }}</div>
                    <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#EFA7C4]/45 text-[#49323D]">
                        {{ str_replace('_', ' ', $authUser->role) }}
                    </span>
                </div>
            @endif

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="w-full sidebar-link flex items-center justify-center gap-2 px-3.5 py-2.5 rounded-xl bg-white/80 hover:bg-[#D875A0] hover:text-white text-[#49323D] font-semibold text-sm shadow-xs cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                    <span>Logout</span>
                </button>
            </form>
        </div>
    </aside>

    <!-- Main Content Area -->
    <div class="flex-1 flex flex-col min-w-0">
        <!-- Top Header -->
        <header class="sticky top-0 z-20 bg-white/85 backdrop-blur-md border-b border-[#F3D1DF] px-4 sm:px-6 lg:px-8 py-3.5 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <button type="button" onclick="toggleSidebar()" class="lg:hidden p-2 rounded-xl bg-[#F8DCE8] text-[#49323D] hover:bg-[#EFA7C4]">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <div>
                    <h1 class="text-lg sm:text-xl font-bold text-[#49323D]">@yield('page_title', 'Dashboard')</h1>
                    <p class="text-xs text-[#8C5B73] hidden sm:block">@yield('page_subtitle', 'SAMOSIR CARGO — Global Shipment Visibility & Tracking Platform')</p>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <form action="{{ route('tracking.index') }}" method="GET" class="hidden md:flex items-center">
                    <input type="text" name="shipment_number" value="{{ request('shipment_number') }}" placeholder="Quick track e.g. SC-2026-0001" class="input-pastel text-xs px-3 py-2 w-56 rounded-r-none border-r-0" />
                    <button type="submit" class="px-3 py-2 bg-[#EFA7C4] hover:bg-[#D875A0] hover:text-white text-[#49323D] text-xs font-semibold rounded-r-xl border border-[#EAC5D5] transition-colors cursor-pointer">
                        Track
                    </button>
                </form>

                <a href="{{ route('notifications.index') }}" class="relative p-2.5 rounded-xl bg-[#F8DCE8] hover:bg-[#EFA7C4] text-[#49323D] transition-colors" title="Notifications">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                    @if($unreadNotifications > 0)
                        <span class="absolute -top-1 -right-1 w-5 h-5 rounded-full bg-[#D875A0] text-white text-[10px] font-bold flex items-center justify-center">
                            {{ $unreadNotifications > 9 ? '9+' : $unreadNotifications }}
                        </span>
                    @endif
                </a>
            </div>
        </header>

        <!-- Page Body -->
        <main class="flex-1 p-4 sm:p-6 lg:p-8 space-y-6">
            @if(session('success'))
                <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium flex items-center justify-between shadow-xs">
                    <span>{{ session('success') }}</span>
                    <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-900 font-bold ml-4">&times;</button>
                </div>
            @endif

            @if($errors->any())
                <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm shadow-xs">
                    <div class="font-bold mb-1">Please check the following:</div>
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

<script>
    function toggleSidebar() {
        const sidebar = document.getElementById('app-sidebar');
        const backdrop = document.getElementById('sidebar-backdrop');
        sidebar.classList.toggle('-translate-x-full');
        backdrop.classList.toggle('hidden');
    }
</script>
@stack('scripts')
</body>
</html>
