<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Services\ExternalIntegrationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ExceptionAndExternalApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_exception_reporting_resolution_and_timeline_integration(): void
    {
        $operator = User::factory()->create(['role' => User::ROLE_LOGISTICS_OPERATOR]);
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $carrier = Carrier::factory()->create();
        $origin = Location::factory()->create();
        $dest = Location::factory()->create();

        $shipment = Shipment::factory()->create([
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
            'created_by' => $operator->id,
            'status' => Shipment::STATUS_IN_TRANSIT,
        ]);

        Sanctum::actingAs($operator);

        // Report exception
        $createExc = $this->postJson("/api/shipments/{$shipment->id}/exceptions", [
            'type' => ShipmentException::TYPE_CUSTOMS_HOLD,
            'severity' => ShipmentException::SEVERITY_HIGH,
            'title' => 'Customs Tariff Verification',
            'description' => 'Awaiting commercial invoice stamp.',
        ]);

        $createExc->assertStatus(201)
            ->assertJsonPath('data.status', ShipmentException::STATUS_OPEN);

        $exceptionId = $createExc->json('data.id');

        // Verify EXCEPTION tracking event + customer notification created
        $this->assertDatabaseHas('tracking_events', [
            'shipment_id' => $shipment->id,
            'event_type' => TrackingEvent::TYPE_EXCEPTION,
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $customer->id,
            'shipment_id' => $shipment->id,
            'type' => 'EXCEPTION_ALERT',
        ]);

        // Transition OPEN -> INVESTIGATING -> RESOLVED
        $this->patchJson("/api/exceptions/{$exceptionId}", [
            'status' => ShipmentException::STATUS_INVESTIGATING,
        ])->assertStatus(200)->assertJsonPath('data.status', ShipmentException::STATUS_INVESTIGATING);

        $this->patchJson("/api/exceptions/{$exceptionId}", [
            'status' => ShipmentException::STATUS_RESOLVED,
            'resolution_notes' => 'Tariff document approved by customs.',
        ])->assertStatus(200)->assertJsonPath('data.status', ShipmentException::STATUS_RESOLVED);

        $this->assertNotNull(ShipmentException::find($exceptionId)?->resolved_at);

        // Cannot regress RESOLVED -> OPEN
        $this->patchJson("/api/exceptions/{$exceptionId}", [
            'status' => ShipmentException::STATUS_OPEN,
        ])->assertStatus(422);
    }

    public function test_external_api_service_handles_success_timeout_error_and_empty_payloads(): void
    {
        $service = app(ExternalIntegrationService::class);

        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::sequence()
                ->push([
                    [
                        'display_name' => 'Port of Singapore, Singapore',
                        'lat' => '1.2644',
                        'lon' => '103.8220',
                        'address' => ['city' => 'Singapore', 'country' => 'Singapore', 'country_code' => 'sg'],
                    ],
                ], 200)
                ->push([], 200)
                ->push(['error' => 'Rate limited'], 503),

            'api.open-meteo.com/*' => Http::sequence()
                ->push([
                    'current' => [
                        'time' => '2026-11-27T12:00',
                        'temperature_2m' => 29.4,
                        'wind_speed_10m' => 14.2,
                        'weather_code' => 2,
                    ],
                ], 200)
                ->push([], 200),
        ]);

        // 1. Success responses
        $geoOk = $service->geocode('Singapore');
        $this->assertTrue($geoOk['success']);
        $this->assertSame(1.2644, $geoOk['results'][0]['latitude']);

        $weatherOk = $service->getWeather(1.2644, 103.8220);
        $this->assertTrue($weatherOk['success']);
        $this->assertSame('Partly Cloudy', $weatherOk['data']['condition']);

        // 2. Empty responses
        $this->assertFalse($service->geocode('Nowhere')['success']);
        $this->assertFalse($service->getWeather(0, 0)['success']);

        // 3. HTTP Error response
        $geoErr = $service->geocode('Jakarta');
        $this->assertFalse($geoErr['success']);
        $this->assertStringContainsString('503', (string) $geoErr['error']);
    }

    public function test_external_api_service_handles_connection_timeout_gracefully(): void
    {
        $service = app(ExternalIntegrationService::class);

        Http::fake([
            'api.open-meteo.com/*' => fn () => throw new ConnectionException('Timed out'),
        ]);

        $weatherTimeout = $service->getWeather(-6.1, 106.8);
        $this->assertFalse($weatherTimeout['success']);
        $this->assertStringContainsString('timed out', strtolower((string) $weatherTimeout['error']));
    }

    public function test_geocode_handles_connection_timeout_gracefully(): void
    {
        $service = app(ExternalIntegrationService::class);

        Http::fake([
            'nominatim.openstreetmap.org/*' => fn () => throw new ConnectionException('cURL error 28: Operation timed out'),
        ]);

        $geoTimeout = $service->geocode('Port of Singapore');
        $this->assertFalse($geoTimeout['success']);
        $this->assertStringContainsString('timed out', strtolower((string) $geoTimeout['error']));
    }

    public function test_web_locations_geocode_endpoint_returns_coordinates(): void
    {
        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::response([
                [
                    'display_name' => 'Port of Singapore, Singapore',
                    'lat' => '1.2644',
                    'lon' => '103.8220',
                    'address' => ['city' => 'Singapore', 'country' => 'Singapore', 'country_code' => 'sg'],
                ],
            ], 200),
        ]);

        $admin = User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]);
        $this->actingAs($admin)
            ->getJson(route('locations.geocode', ['q' => 'Port of Singapore']))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('results.0.latitude', 1.2644)
            ->assertJsonPath('results.0.longitude', 103.822);
    }
}
