<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LiveTrackingTest extends TestCase
{
    use RefreshDatabase;

    private function createShipmentFixture(): array
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]);
        $operator = User::factory()->create(['role' => User::ROLE_LOGISTICS_OPERATOR]);
        $customerA = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'company_name' => 'Samosir Export Co']);
        $customerB = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $carrier = Carrier::factory()->create(['mode' => 'SEA']);
        $origin = Location::factory()->create([
            'name' => 'Port of Tanjung Priok',
            'code' => 'IDJKT',
            'city' => 'Jakarta',
            'latitude' => -6.1025,
            'longitude' => 106.8806,
        ]);
        $destination = Location::factory()->create([
            'name' => 'PSA Singapore Terminal',
            'code' => 'SGSIN',
            'city' => 'Singapore',
            'latitude' => 1.2644,
            'longitude' => 103.8220,
        ]);

        $shipment = Shipment::factory()->create([
            'shipment_number' => 'SC-2026-LIVE-01',
            'customer_id' => $customerA->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $destination->id,
            'created_by' => $operator->id,
            'status' => Shipment::STATUS_IN_TRANSIT,
        ]);

        TrackingEvent::create([
            'shipment_id' => $shipment->id,
            'location_id' => $origin->id,
            'recorded_by' => $operator->id,
            'created_by' => $operator->id,
            'event_type' => TrackingEvent::TYPE_DEPARTED,
            'tracking_source' => TrackingEvent::SOURCE_MANUAL,
            'is_simulation' => false,
            'status' => Shipment::STATUS_IN_TRANSIT,
            'location_name' => 'Port of Tanjung Priok (Jakarta)',
            'location' => 'Port of Tanjung Priok (Jakarta)',
            'latitude' => $origin->latitude,
            'longitude' => $origin->longitude,
            'description' => 'Initial departure checkpoint.',
            'event_time' => now()->subHours(4),
        ]);

        return compact('admin', 'operator', 'customerA', 'customerB', 'shipment', 'origin', 'destination');
    }

    public function test_live_tracking_endpoints_require_authentication_and_enforce_roles(): void
    {
        $f = $this->createShipmentFixture();
        $shipment = $f['shipment'];

        // Unauthenticated
        $this->getJson("/api/shipments/{$shipment->id}/live-tracking")->assertStatus(401);
        $this->postJson("/api/shipments/{$shipment->id}/gps", ['latitude' => 1.0, 'longitude' => 103.0])->assertStatus(401);
        $this->postJson("/api/shipments/{$shipment->id}/simulate")->assertStatus(401);

        // Customer A can view own shipment live tracking
        Sanctum::actingAs($f['customerA']);
        $this->getJson("/api/shipments/{$shipment->id}/live-tracking")
            ->assertStatus(200)
            ->assertJsonPath('shipment.shipment_number', 'SC-2026-LIVE-01')
            ->assertJsonPath('current_position.location', 'Port of Tanjung Priok (Jakarta)');

        // Customer A cannot mutate GPS or simulation
        $this->postJson("/api/shipments/{$shipment->id}/gps", ['latitude' => -2.0, 'longitude' => 105.0])->assertStatus(403);
        $this->postJson("/api/shipments/{$shipment->id}/simulate")->assertStatus(403);

        // Customer B cannot view Customer A's shipment
        Sanctum::actingAs($f['customerB']);
        $this->getJson("/api/shipments/{$shipment->id}/live-tracking")->assertStatus(403);

        // Administrator can view all shipments
        Sanctum::actingAs($f['admin']);
        $this->getJson("/api/shipments/{$shipment->id}/live-tracking")->assertStatus(200);
    }

    public function test_operator_can_record_gps_realtime_coordinates_and_preserve_history(): void
    {
        $f = $this->createShipmentFixture();
        $shipment = $f['shipment'];

        Sanctum::actingAs($f['operator']);

        // Invalid coordinates rejected by backend validation
        $this->postJson("/api/shipments/{$shipment->id}/gps", [
            'latitude' => 120.5,
            'longitude' => 250.0,
        ])->assertStatus(422)->assertJsonValidationErrors(['latitude', 'longitude']);

        // Valid actual GPS coordinate update
        $gpsResponse = $this->postJson("/api/shipments/{$shipment->id}/gps", [
            'latitude' => -1.543210,
            'longitude' => 105.678900,
            'location' => 'Karimata Strait Buoy 4',
            'speed_kmh' => 34.5,
            'heading' => 342.0,
            'description' => 'Actual AIS/GPS transponder ping.',
        ]);

        $gpsResponse->assertStatus(201)
            ->assertJsonPath('data.tracking_source', TrackingEvent::SOURCE_GPS_REALTIME)
            ->assertJsonPath('data.is_simulation', false)
            ->assertJsonPath('data.location', 'Karimata Strait Buoy 4')
            ->assertJsonPath('data.created_by', $f['operator']->id)
            ->assertJsonPath('live.current_position.latitude', -1.54321)
            ->assertJsonPath('live.current_position.longitude', 105.6789);

        // Second GPS ping must append without deleting previous history
        $this->postJson("/api/shipments/{$shipment->id}/gps", [
            'latitude' => 0.450000,
            'longitude' => 104.250000,
            'location' => 'Riau Archipelago Approach',
        ])->assertStatus(201);

        $live = $this->getJson("/api/shipments/{$shipment->id}/live-tracking")
            ->assertStatus(200)
            ->assertJsonPath('current_position.location', 'Riau Archipelago Approach')
            ->assertJsonPath('current_position.tracking_source', TrackingEvent::SOURCE_GPS_REALTIME)
            ->assertJsonCount(3, 'timeline');

        $this->assertDatabaseHas('tracking_events', [
            'shipment_id' => $shipment->id,
            'location' => 'Karimata Strait Buoy 4',
            'tracking_source' => TrackingEvent::SOURCE_GPS_REALTIME,
            'is_simulation' => 0,
            'created_by' => $f['operator']->id,
        ]);
        $this->assertDatabaseHas('tracking_events', [
            'shipment_id' => $shipment->id,
            'location' => 'Port of Tanjung Priok (Jakarta)',
        ]);
    }

    public function test_demo_simulation_advances_coordinates_with_simulation_label(): void
    {
        $f = $this->createShipmentFixture();
        $shipment = $f['shipment'];

        Sanctum::actingAs($f['operator']);

        $simRes = $this->postJson("/api/shipments/{$shipment->id}/simulate");

        $simRes->assertStatus(201)
            ->assertJsonPath('data.tracking_source', TrackingEvent::SOURCE_SIMULATION)
            ->assertJsonPath('data.is_simulation', true)
            ->assertJsonPath('live.current_position.is_simulation', true);

        $this->assertStringContainsString('[SIMULATION]', (string) $simRes->json('data.description'));

        // Complete simulated delivery -> terminal DELIVERED
        $deliverRes = $this->postJson("/api/shipments/{$shipment->id}/simulate", [
            'progress_percent' => 100,
            'complete_delivery' => true,
        ]);

        $deliverRes->assertStatus(201)
            ->assertJsonPath('live.shipment.status', Shipment::STATUS_DELIVERED);

        // Further simulation on terminal DELIVERED shipment must fail with 422
        $this->postJson("/api/shipments/{$shipment->id}/simulate")
            ->assertStatus(422)
            ->assertJsonValidationErrors('status');
    }

    public function test_stateful_web_session_can_poll_live_tracking_api_and_render_tracking_page(): void
    {
        $f = $this->createShipmentFixture();
        $shipment = $f['shipment'];

        // Web tracking page renders required panel fields & live polling setup for operator
        $this->actingAs($f['operator'])
            ->get(route('tracking.index', ['shipment_id' => $shipment->id]))
            ->assertStatus(200)
            ->assertSee('SAMOSIR CARGO')
            ->assertSee('SC-2026-LIVE-01')
            ->assertSee('Shipment Number')
            ->assertSee('Customer Name')
            ->assertSee('Latitude')
            ->assertSee('Longitude')
            ->assertSee('Last Updated')
            ->assertSee('Mode A: GPS Real-Time Input')
            ->assertSee('Mode B: Demo Tracking Simulation');

        // Customer sees live map & details, NOT operator mutation forms
        $this->actingAs($f['customerA'])
            ->get(route('tracking.index', ['shipment_id' => $shipment->id]))
            ->assertStatus(200)
            ->assertSee('SC-2026-LIVE-01')
            ->assertDontSee('Mode A: GPS Real-Time Input')
            ->assertDontSee('Mode B: Demo Tracking Simulation');

        // Stateful SPA/Fetch session request from browser (cookie + Referer) succeeds
        $this->actingAs($f['customerA'])
            ->withHeaders(['Referer' => 'http://localhost:8000/tracking'])
            ->getJson("/api/shipments/{$shipment->id}/live-tracking")
            ->assertStatus(200)
            ->assertJsonPath('shipment.shipment_number', 'SC-2026-LIVE-01');
    }
}
