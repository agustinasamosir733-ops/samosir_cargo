<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class ExternalIntegrationService
{
    /**
     * Geocode a city, port, or address using OpenStreetMap Nominatim.
     *
     * @return array{
     *     success: bool,
     *     provider: string,
     *     results: array<int, array<string, mixed>>,
     *     error: ?string
     * }
     */
    public function geocode(string $query): array
    {
        $trimmed = trim($query);
        if ($trimmed === '') {
            return [
                'success' => false,
                'provider' => 'Nominatim OpenStreetMap',
                'results' => [],
                'error' => 'Search query cannot be empty.',
            ];
        }

        $baseUrl = rtrim((string) config('cargotrace.external_apis.geocoding.base_url'), '/');
        $userAgent = (string) config('cargotrace.external_apis.geocoding.user_agent', 'SamosirCargo/1.0');
        $timeout = (int) config('cargotrace.external_apis.geocoding.timeout', 15);
        $connectTimeout = (int) config('cargotrace.external_apis.geocoding.connect_timeout', 8);

        try {
            $response = Http::withHeaders([
                'User-Agent' => $userAgent,
                'Accept' => 'application/json',
            ])
                ->connectTimeout($connectTimeout)
                ->timeout($timeout)
                ->retry(1, 300, fn (\Exception $exception): bool => $exception instanceof ConnectionException, throw: false)
                ->get("{$baseUrl}/search", [
                    'q' => $trimmed,
                    'format' => 'json',
                    'addressdetails' => 1,
                    'limit' => 5,
                ]);

            if (! $response->successful()) {
                $message = $response->status() === 429
                    ? 'Geocoding rate limit reached (HTTP 429). Please wait a moment and try again.'
                    : "Geocoding service returned HTTP {$response->status()}.";

                return [
                    'success' => false,
                    'provider' => 'Nominatim OpenStreetMap',
                    'results' => [],
                    'error' => $message,
                ];
            }

            $payload = $response->json();
            if (! is_array($payload) || empty($payload)) {
                return [
                    'success' => false,
                    'provider' => 'Nominatim OpenStreetMap',
                    'results' => [],
                    'error' => 'No matching coordinates found for the specified location.',
                ];
            }

            $results = collect($payload)->map(function (array $item): array {
                $address = $item['address'] ?? [];

                return [
                    'display_name' => $item['display_name'] ?? 'Unknown Location',
                    'city' => $address['city']
                        ?? $address['town']
                        ?? $address['village']
                        ?? $address['municipality']
                        ?? $address['county']
                        ?? $address['state']
                        ?? '',
                    'country' => $address['country'] ?? '',
                    'country_code' => strtoupper((string) ($address['country_code'] ?? '')),
                    'latitude' => isset($item['lat']) ? round((float) $item['lat'], 7) : null,
                    'longitude' => isset($item['lon']) ? round((float) $item['lon'], 7) : null,
                ];
            })->filter(fn (array $item) => $item['latitude'] !== null && $item['longitude'] !== null)
                ->values()
                ->all();

            return [
                'success' => ! empty($results),
                'provider' => 'Nominatim OpenStreetMap',
                'results' => $results,
                'error' => empty($results) ? 'Geocoding response did not contain valid coordinates.' : null,
            ];
        } catch (ConnectionException $e) {
            Log::warning('Nominatim geocoding connection error', [
                'query' => $trimmed,
                'message' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'provider' => 'Nominatim OpenStreetMap',
                'results' => [],
                'error' => 'Geocoding request timed out or could not reach the external server.',
            ];
        } catch (Throwable $e) {
            Log::error('Nominatim geocoding unexpected error', [
                'query' => $trimmed,
                'message' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'provider' => 'Nominatim OpenStreetMap',
                'results' => [],
                'error' => 'Unable to retrieve geocoding data right now.',
            ];
        }
    }

    /**
     * Fetch current weather conditions for given coordinates using Open-Meteo.
     *
     * @return array{
     *     success: bool,
     *     provider: string,
     *     data: ?array<string, mixed>,
     *     disclaimer: string,
     *     error: ?string
     * }
     */
    public function getWeather(float $latitude, float $longitude): array
    {
        $baseUrl = rtrim((string) config('cargotrace.external_apis.weather.base_url'), '/');
        $apiKey = (string) config('cargotrace.external_apis.weather.api_key', '');
        $timeout = (int) config('cargotrace.external_apis.weather.timeout', 8);
        $disclaimer = 'Informational live weather snapshot only; not used as proof or automated prediction of shipment delay.';

        try {
            $params = [
                'latitude' => $latitude,
                'longitude' => $longitude,
                'current' => 'temperature_2m,wind_speed_10m,weather_code',
                'timezone' => 'auto',
            ];

            if ($apiKey !== '') {
                $params['apikey'] = $apiKey;
            }

            $response = Http::acceptJson()->timeout($timeout)->get("{$baseUrl}/forecast", $params);

            if (! $response->successful()) {
                return [
                    'success' => false,
                    'provider' => 'Open-Meteo Weather API',
                    'data' => null,
                    'disclaimer' => $disclaimer,
                    'error' => "Weather service returned HTTP {$response->status()}.",
                ];
            }

            $payload = $response->json();
            $current = is_array($payload) ? ($payload['current'] ?? null) : null;

            if (! is_array($current) || ! isset($current['temperature_2m'])) {
                return [
                    'success' => false,
                    'provider' => 'Open-Meteo Weather API',
                    'data' => null,
                    'disclaimer' => $disclaimer,
                    'error' => 'Weather service returned empty or incomplete observation data.',
                ];
            }

            $code = (int) ($current['weather_code'] ?? 0);

            return [
                'success' => true,
                'provider' => 'Open-Meteo Weather API',
                'data' => [
                    'temperature_c' => (float) $current['temperature_2m'],
                    'wind_speed_kmh' => (float) ($current['wind_speed_10m'] ?? 0),
                    'weather_code' => $code,
                    'condition' => $this->describeWeatherCode($code),
                    'observed_at' => $current['time'] ?? now()->toIso8601String(),
                ],
                'disclaimer' => $disclaimer,
                'error' => null,
            ];
        } catch (ConnectionException) {
            return [
                'success' => false,
                'provider' => 'Open-Meteo Weather API',
                'data' => null,
                'disclaimer' => $disclaimer,
                'error' => 'Weather API request timed out.',
            ];
        } catch (Throwable) {
            return [
                'success' => false,
                'provider' => 'Open-Meteo Weather API',
                'data' => null,
                'disclaimer' => $disclaimer,
                'error' => 'Weather observation currently unavailable.',
            ];
        }
    }

    private function describeWeatherCode(int $code): string
    {
        return match (true) {
            $code === 0 => 'Clear Sky',
            in_array($code, [1, 2, 3], true) => 'Partly Cloudy',
            in_array($code, [45, 48], true) => 'Fog / Low Visibility',
            in_array($code, [51, 53, 55, 61, 63, 65], true) => 'Rain',
            in_array($code, [71, 73, 75, 77], true) => 'Snow / Ice',
            in_array($code, [80, 81, 82], true) => 'Rain Showers',
            $code >= 95 => 'Thunderstorm / Squall',
            default => 'Variable Conditions',
        };
    }
}
