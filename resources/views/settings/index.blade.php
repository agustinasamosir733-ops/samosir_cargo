@extends('layouts.app')

@section('title', 'Settings')
@section('page_title', 'Platform Settings & Delay Thresholds')
@section('page_subtitle', 'Configure deterministic delay severity rules and inspect external API connectivity')

@section('content')
<div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
    <div class="soft-card p-6">
        <h2 class="text-base font-bold text-[#49323D] mb-1">Delay Severity Thresholds</h2>
        <p class="text-xs text-[#8C5B73] mb-5">Rule: 0–LOW Max &rarr; LOW | &gt;LOW–MEDIUM Max &rarr; MEDIUM | &gt;MEDIUM Max &rarr; HIGH</p>

        <form method="POST" action="{{ route('settings.update') }}" class="space-y-4">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold mb-1">LOW Delay Max Hours *</label>
                    <input type="number" step="0.5" min="1" name="delay_low_max_hours" value="{{ old('delay_low_max_hours', $thresholds['low_max_hours']) }}" required class="input-pastel w-full px-3.5 py-2.5 text-sm" />
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">MEDIUM Delay Max Hours *</label>
                    <input type="number" step="0.5" min="2" name="delay_medium_max_hours" value="{{ old('delay_medium_max_hours', $thresholds['medium_max_hours']) }}" required class="input-pastel w-full px-3.5 py-2.5 text-sm" />
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold mb-1">Platform Brand Name *</label>
                    <input type="text" name="platform_name" value="{{ old('platform_name', $platformName) }}" required class="input-pastel w-full px-3.5 py-2.5 text-sm" />
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Operations Support Email *</label>
                    <input type="email" name="support_email" value="{{ old('support_email', $supportEmail) }}" required class="input-pastel w-full px-3.5 py-2.5 text-sm" />
                </div>
            </div>

            <button type="submit" class="btn-primary px-6 py-2.5 text-sm font-semibold cursor-pointer">Save Settings &amp; Re-evaluate Shipments</button>
        </form>
    </div>

    <div class="soft-card p-6 space-y-4">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-base font-bold text-[#49323D]">External API Integrations</h2>
                <p class="text-xs text-[#8C5B73]">Nominatim OpenStreetMap Geocoding &amp; Open-Meteo Weather</p>
            </div>
            <a href="{{ route('settings.index', ['test_apis' => 1]) }}" class="btn-secondary px-4 py-2 text-xs font-semibold">Test Connectivity</a>
        </div>

        <div class="p-4 rounded-xl bg-[#FFF7FA] border border-[#F3D1DF] text-xs space-y-2">
            <div><strong>Geocoding Endpoint:</strong> <code>{{ config('cargotrace.external_apis.geocoding.base_url') }}</code></div>
            <div><strong>Weather Endpoint:</strong> <code>{{ config('cargotrace.external_apis.weather.base_url') }}</code></div>
            <div><strong>API Key Storage:</strong> Loaded via <code>.env</code> (never hardcoded in repository)</div>
        </div>

        @if($apiTest !== null)
            <div class="space-y-3 text-xs">
                <div class="p-3.5 rounded-xl border {{ $apiTest['geocoding']['success'] ? 'bg-emerald-50 border-emerald-200' : 'bg-rose-50 border-rose-200' }}">
                    <div class="font-bold">Nominatim Geocoding Test: {{ $apiTest['geocoding']['success'] ? 'CONNECTED' : 'FALLBACK / ERROR' }}</div>
                    <div class="mt-1">{{ $apiTest['geocoding']['success'] ? ($apiTest['geocoding']['results'][0]['display_name'] ?? 'OK') : $apiTest['geocoding']['error'] }}</div>
                </div>
                <div class="p-3.5 rounded-xl border {{ $apiTest['weather']['success'] ? 'bg-emerald-50 border-emerald-200' : 'bg-rose-50 border-rose-200' }}">
                    <div class="font-bold">Open-Meteo Weather Test: {{ $apiTest['weather']['success'] ? 'CONNECTED' : 'FALLBACK / ERROR' }}</div>
                    <div class="mt-1">
                        @if($apiTest['weather']['success'])
                            Singapore: {{ $apiTest['weather']['data']['condition'] }}, {{ $apiTest['weather']['data']['temperature_c'] }} °C
                        @else
                            {{ $apiTest['weather']['error'] }}
                        @endif
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
