<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ShipmentApiCrudTest extends TestCase
{
    use RefreshDatabase;

    private function createFixtures(): array
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]);
        $operator = User::factory()->create(['role' => User::ROLE_LOGISTICS_OPERATOR]);
        $customerA = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $customerB = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $carrier = Carrier::factory()->create();
        $origin = Location::factory()->create(['code' => 'IDJKT']);
        $hub = Location::factory()->create(['code' => 'SGSIN']);
        $destination = Location::factory()->create(['code' => 'NLRTM']);

        return compact('admin', 'operator', 'customerA', 'customerB', 'carrier', 'origin', 'hub', 'destination');
    }

    public function test_get_api_shipments_lists_shipments_with_role_scoping_and_pagination(): void
    {
        $f = $this->createFixtures();

        Shipment::factory()->create([
            'shipment_number' => 'SC-API-0001',
            'customer_id' => $f['customerA']->id,
            'carrier_id' => $f['carrier']->id,
            'origin_location_id' => $f['origin']->id,
            'destination_location_id' => $f['destination']->id,
            'created_by' => $f['operator']->id,
            'status' => Shipment::STATUS_IN_TRANSIT,
        ]);

        Shipment::factory()->create([
            'shipment_number' => 'SC-API-0002',
            'customer_id' => $f['customerB']->id,
            'carrier_id' => $f['carrier']->id,
            'origin_location_id' => $f['hub']->id,
            'destination_location_id' => $f['destination']->id,
            'created_by' => $f['operator']->id,
            'status' => Shipment::STATUS_CREATED,
        ]);

        // Unauthenticated blocked
        $this->getJson('/api/shipments')->assertStatus(401);

        // Operator sees all shipments
        Sanctum::actingAs($f['operator']);
        $this->getJson('/api/shipments')
            ->assertStatus(200)
            ->assertJsonStructure(['data', 'current_page', 'per_page', 'total'])
            ->assertJsonCount(2, 'data');

        // Filter by status
        $this->getJson('/api/shipments?status=IN_TRANSIT')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.shipment_number', 'SC-API-0001');

        // Customer A only sees their own shipment
        Sanctum::actingAs($f['customerA']);
        $this->getJson('/api/shipments')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.shipment_number', 'SC-API-0001');
    }

    public function test_post_api_shipments_creates_shipment_with_validation_and_authorization(): void
    {
        $f = $this->createFixtures();

        $payload = [
            'shipment_number' => 'SC-API-CREATE-01',
            'reference_number' => 'PO-9910',
            'customer_id' => $f['customerA']->id,
            'carrier_id' => $f['carrier']->id,
            'origin_location_id' => $f['origin']->id,
            'destination_location_id' => $f['destination']->id,
            'cargo_type' => 'Medical Cold Chain',
            'total_weight' => 1500.75,
            'total_volume' => 8.40,
            'expected_departure' => now()->addDay()->toDateTimeString(),
            'expected_arrival' => now()->addDays(7)->toDateTimeString(),
            'estimated_arrival' => now()->addDays(7)->addHours(4)->toDateTimeString(),
            'items' => [
                ['sku' => 'MED-01', 'name' => 'Vaccine Coolers', 'quantity' => 5, 'unit' => 'CRATE', 'weight' => 1500.75],
            ],
        ];

        // Customer cannot create shipment
        Sanctum::actingAs($f['customerA']);
        $this->postJson('/api/shipments', $payload)->assertStatus(403);

        // Validation error (missing required fields & identical origin/destination)
        Sanctum::actingAs($f['operator']);
        $this->postJson('/api/shipments', [
            'origin_location_id' => $f['origin']->id,
            'destination_location_id' => $f['origin']->id,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['customer_id', 'carrier_id', 'origin_location_id', 'cargo_type', 'total_weight', 'total_volume', 'expected_arrival']);

        // Valid creation
        $res = $this->postJson('/api/shipments', $payload);
        $res->assertStatus(201)
            ->assertJsonPath('message', 'Shipment created successfully.')
            ->assertJsonPath('data.shipment_number', 'SC-API-CREATE-01')
            ->assertJsonPath('data.status', Shipment::STATUS_CREATED)
            ->assertJsonPath('data.is_delayed', true)
            ->assertJsonPath('data.delay_severity', Shipment::DELAY_LOW);

        $this->assertDatabaseHas('shipments', [
            'shipment_number' => 'SC-API-CREATE-01',
            'cargo_type' => 'Medical Cold Chain',
        ]);
        $this->assertDatabaseHas('shipment_items', [
            'sku' => 'MED-01',
            'name' => 'Vaccine Coolers',
        ]);

        // Duplicate shipment_number rejected with 422
        $this->postJson('/api/shipments', $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors('shipment_number');
    }

    public function test_get_api_shipment_detail_returns_json_and_handles_not_found_and_authorization(): void
    {
        $f = $this->createFixtures();

        $shipment = Shipment::factory()->create([
            'shipment_number' => 'SC-API-SHOW-01',
            'customer_id' => $f['customerA']->id,
            'carrier_id' => $f['carrier']->id,
            'origin_location_id' => $f['origin']->id,
            'destination_location_id' => $f['destination']->id,
            'created_by' => $f['operator']->id,
        ]);

        // Owning customer can view
        Sanctum::actingAs($f['customerA']);
        $this->getJson("/api/shipments/{$shipment->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.shipment_number', 'SC-API-SHOW-01')
            ->assertJsonStructure(['data', 'eta_evaluation']);

        // Other customer blocked
        Sanctum::actingAs($f['customerB']);
        $this->getJson("/api/shipments/{$shipment->id}")->assertStatus(403);

        // Missing shipment returns 404 JSON
        Sanctum::actingAs($f['admin']);
        $this->getJson('/api/shipments/999999')
            ->assertStatus(404)
            ->assertJsonStructure(['message']);
    }

    public function test_put_api_shipment_updates_data_and_validates_business_rules(): void
    {
        $f = $this->createFixtures();

        $shipment = Shipment::factory()->create([
            'shipment_number' => 'SC-API-PUT-01',
            'customer_id' => $f['customerA']->id,
            'carrier_id' => $f['carrier']->id,
            'origin_location_id' => $f['origin']->id,
            'destination_location_id' => $f['destination']->id,
            'created_by' => $f['operator']->id,
            'status' => Shipment::STATUS_CREATED,
        ]);

        // Customer blocked
        Sanctum::actingAs($f['customerA']);
        $this->putJson("/api/shipments/{$shipment->id}", ['cargo_type' => 'Hacked'])->assertStatus(403);

        Sanctum::actingAs($f['operator']);

        // Cannot set origin equal to existing destination via partial PUT
        $this->putJson("/api/shipments/{$shipment->id}", [
            'origin_location_id' => $f['destination']->id,
        ])->assertStatus(422)->assertJsonValidationErrors('destination_location_id');

        // Cannot bypass lifecycle via direct status update
        $this->putJson("/api/shipments/{$shipment->id}", [
            'status' => Shipment::STATUS_DELIVERED,
        ])->assertStatus(422)->assertJsonValidationErrors('status');

        // Valid PUT update
        $this->putJson("/api/shipments/{$shipment->id}", [
            'cargo_type' => 'Solar Inverters',
            'total_weight' => 3200.5,
            'destination_location_id' => $f['hub']->id,
            'notes' => 'Updated via PUT /api/shipments/{id}',
        ])->assertStatus(200)
            ->assertJsonPath('message', 'Shipment updated successfully.')
            ->assertJsonPath('data.cargo_type', 'Solar Inverters')
            ->assertJsonPath('data.destination_location_id', $f['hub']->id);

        $this->assertDatabaseHas('shipments', [
            'id' => $shipment->id,
            'cargo_type' => 'Solar Inverters',
            'destination_location_id' => $f['hub']->id,
        ]);

        // Non-existent ID returns 404 JSON
        $this->putJson('/api/shipments/999999', ['cargo_type' => 'Missing'])->assertStatus(404);
    }

    public function test_delete_api_shipment_removes_shipment_and_enforces_terminal_rules(): void
    {
        $f = $this->createFixtures();

        $activeShipment = Shipment::factory()->create([
            'customer_id' => $f['customerA']->id,
            'carrier_id' => $f['carrier']->id,
            'origin_location_id' => $f['origin']->id,
            'destination_location_id' => $f['destination']->id,
            'created_by' => $f['operator']->id,
            'status' => Shipment::STATUS_CREATED,
        ]);

        $deliveredShipment = Shipment::factory()->create([
            'customer_id' => $f['customerA']->id,
            'carrier_id' => $f['carrier']->id,
            'origin_location_id' => $f['origin']->id,
            'destination_location_id' => $f['destination']->id,
            'created_by' => $f['operator']->id,
            'status' => Shipment::STATUS_DELIVERED,
        ]);

        // Customer blocked
        Sanctum::actingAs($f['customerA']);
        $this->deleteJson("/api/shipments/{$activeShipment->id}")->assertStatus(403);

        // Operator cannot delete DELIVERED terminal shipment
        Sanctum::actingAs($f['operator']);
        $this->deleteJson("/api/shipments/{$deliveredShipment->id}")
            ->assertStatus(422)
            ->assertJsonValidationErrors('status');

        // Operator can delete non-delivered shipment
        $this->deleteJson("/api/shipments/{$activeShipment->id}")
            ->assertStatus(200)
            ->assertJsonPath('message', 'Shipment deleted successfully.');
        $this->assertDatabaseMissing('shipments', ['id' => $activeShipment->id]);

        // Admin CAN delete delivered shipment and 404 handled cleanly
        Sanctum::actingAs($f['admin']);
        $this->deleteJson("/api/shipments/{$deliveredShipment->id}")->assertStatus(200);
        $this->deleteJson('/api/shipments/999999')->assertStatus(404);
    }
}
