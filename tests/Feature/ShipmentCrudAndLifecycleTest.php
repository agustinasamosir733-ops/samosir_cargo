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

class ShipmentCrudAndLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_operator_can_crud_shipment_via_api(): void
    {
        $operator = User::factory()->create(['role' => User::ROLE_LOGISTICS_OPERATOR]);
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $carrier = Carrier::factory()->create();
        $origin = Location::factory()->create(['code' => 'IDJKT']);
        $dest = Location::factory()->create(['code' => 'NLRTM']);

        Sanctum::actingAs($operator);

        // Create
        $createRes = $this->postJson('/api/shipments', [
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
            'cargo_type' => 'Industrial Sensors',
            'total_weight' => 2500.5,
            'total_volume' => 14.2,
            'expected_departure' => now()->addDay()->toDateTimeString(),
            'expected_arrival' => now()->addDays(10)->toDateTimeString(),
            'estimated_arrival' => now()->addDays(10)->addHours(8)->toDateTimeString(),
            'items' => [
                ['sku' => 'SNS-01', 'name' => 'Optical Sensor Array', 'quantity' => 10, 'unit' => 'CRATE', 'weight' => 2500.5],
            ],
        ]);

        $createRes->assertStatus(201)
            ->assertJsonPath('data.status', Shipment::STATUS_CREATED)
            ->assertJsonPath('data.is_delayed', true)
            ->assertJsonPath('data.delay_severity', Shipment::DELAY_MEDIUM);

        $shipmentId = $createRes->json('data.id');

        // Read & Filter
        $this->getJson('/api/shipments?status=CREATED')->assertStatus(200)->assertJsonCount(1, 'data');

        // Update
        $this->patchJson("/api/shipments/{$shipmentId}", [
            'cargo_type' => 'Updated Precision Sensors',
            'estimated_arrival' => now()->addDays(9)->toDateTimeString(),
        ])->assertStatus(200)
            ->assertJsonPath('data.cargo_type', 'Updated Precision Sensors')
            ->assertJsonPath('data.is_delayed', false);

        // Delete
        $this->deleteJson("/api/shipments/{$shipmentId}")->assertStatus(200);
        $this->assertDatabaseMissing('shipments', ['id' => $shipmentId]);
    }

    public function test_shipment_lifecycle_and_invalid_status_transitions_are_validated(): void
    {
        $operator = User::factory()->create(['role' => User::ROLE_LOGISTICS_OPERATOR]);
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $carrier = Carrier::factory()->create();
        $origin = Location::factory()->create();
        $hub = Location::factory()->create();
        $dest = Location::factory()->create();

        $shipment = Shipment::factory()->create([
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
            'created_by' => $operator->id,
            'status' => Shipment::STATUS_CREATED,
        ]);

        Sanctum::actingAs($operator);

        // Invalid skip: CREATED -> IN_TRANSIT must fail with 422
        $this->postJson("/api/shipments/{$shipment->id}/tracking", [
            'event_type' => TrackingEvent::TYPE_DEPARTED,
            'status' => Shipment::STATUS_IN_TRANSIT,
            'location_id' => $origin->id,
            'description' => 'Attempted illegal skip',
            'event_time' => now()->addHour()->toDateTimeString(),
        ])->assertStatus(422)->assertJsonValidationErrors('status');

        // Valid sequential lifecycle: CREATED -> BOOKED -> PICKED_UP -> IN_TRANSIT -> DELIVERED
        $t = now();
        $transitions = [
            [Shipment::STATUS_BOOKED, TrackingEvent::TYPE_STATUS_UPDATE, $origin->id, 'Booked vessel'],
            [Shipment::STATUS_PICKED_UP, TrackingEvent::TYPE_STATUS_UPDATE, $origin->id, 'Picked up at warehouse'],
            [Shipment::STATUS_IN_TRANSIT, TrackingEvent::TYPE_DEPARTED, $hub->id, 'Departed origin port'],
            [Shipment::STATUS_DELIVERED, TrackingEvent::TYPE_DELIVERED, $dest->id, 'Delivered to consignee'],
        ];

        foreach ($transitions as $idx => [$status, $eventType, $locId, $desc]) {
            $this->postJson("/api/shipments/{$shipment->id}/tracking", [
                'event_type' => $eventType,
                'status' => $status,
                'location_id' => $locId,
                'description' => $desc,
                'event_time' => $t->copy()->addHours(($idx + 1) * 5)->toDateTimeString(),
            ])->assertStatus(201);
        }

        // Historical tracking events preserved (4 events)
        $this->getJson("/api/shipments/{$shipment->id}/tracking")
            ->assertStatus(200)
            ->assertJsonPath('status', Shipment::STATUS_DELIVERED)
            ->assertJsonCount(4, 'timeline');

        // Terminal status DELIVERED cannot transition back to IN_TRANSIT
        $this->postJson("/api/shipments/{$shipment->id}/tracking", [
            'event_type' => TrackingEvent::TYPE_IN_TRANSIT,
            'status' => Shipment::STATUS_IN_TRANSIT,
            'location_id' => $hub->id,
            'description' => 'Attempted revert from terminal DELIVERED',
            'event_time' => $t->copy()->addHours(30)->toDateTimeString(),
        ])->assertStatus(422)->assertJsonValidationErrors('status');
    }
}
