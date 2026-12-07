<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthAndAccessControlTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_requests_are_blocked(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get('/shipments')->assertRedirect(route('login'));

        $this->getJson('/api/user')->assertStatus(401);
        $this->getJson('/api/shipments')->assertStatus(401);
    }

    public function test_valid_and_invalid_login_on_web_and_api(): void
    {
        $user = User::factory()->create([
            'email' => 'customer@samosircargo.test',
            'password' => 'secret123',
            'role' => User::ROLE_CUSTOMER,
        ]);

        // Invalid API login
        $this->postJson('/api/login', [
            'email' => 'customer@samosircargo.test',
            'password' => 'wrong-password',
        ])->assertStatus(401);

        // Valid API login
        $apiLogin = $this->postJson('/api/login', [
            'email' => 'customer@samosircargo.test',
            'password' => 'secret123',
        ]);
        $apiLogin->assertStatus(200)->assertJsonStructure(['token', 'user']);

        // Invalid web login
        $this->post('/login', [
            'email' => 'customer@samosircargo.test',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');

        // Valid web login
        $this->post('/login', [
            'email' => 'customer@samosircargo.test',
            'password' => 'secret123',
        ])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_role_based_authorization_is_enforced_in_backend(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]);
        $operator = User::factory()->create(['role' => User::ROLE_LOGISTICS_OPERATOR]);
        $customerA = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $customerB = User::factory()->create(['role' => User::ROLE_CUSTOMER]);

        $carrier = Carrier::factory()->create();
        $origin = Location::factory()->create();
        $dest = Location::factory()->create();

        $shipmentA = Shipment::factory()->create([
            'customer_id' => $customerA->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
            'created_by' => $operator->id,
        ]);

        // Customer cannot access admin/operator pages or mutate shipments
        $this->actingAs($customerA)->get('/users')->assertStatus(403);
        $this->actingAs($customerA)->get('/audit-logs')->assertStatus(403);
        $this->actingAs($customerA)->get('/settings')->assertStatus(403);
        $this->actingAs($customerA)->get('/carriers')->assertStatus(403);
        $this->actingAs($customerA)->get('/reports')->assertStatus(403);
        $this->actingAs($customerA)->get('/shipments/create')->assertStatus(403);

        // Customer cannot view another customer's shipment
        $this->actingAs($customerB)->get("/shipments/{$shipmentA->id}")->assertStatus(403);
        Sanctum::actingAs($customerB);
        $this->getJson("/api/shipments/{$shipmentA->id}")->assertStatus(403);

        // Customer CAN view their own shipment
        $this->actingAs($customerA)->get("/shipments/{$shipmentA->id}")->assertStatus(200);

        // Operator cannot access Admin-only routes or create carriers/locations via API
        $this->actingAs($operator)->get('/users')->assertStatus(403);
        $this->actingAs($operator)->get('/audit-logs')->assertStatus(403);
        $this->actingAs($operator)->get('/settings')->assertStatus(403);

        Sanctum::actingAs($operator);
        $this->postJson('/api/carriers', [
            'name' => 'Blocked Carrier',
            'code' => 'BLK01',
            'mode' => 'SEA',
        ])->assertStatus(403);

        // Admin CAN access admin pages and create carriers via API
        $this->actingAs($admin)->get('/users')->assertStatus(200);
        $this->actingAs($admin)->get('/audit-logs')->assertStatus(200);
        $this->actingAs($admin)->get('/settings')->assertStatus(200);

        Sanctum::actingAs($admin);
        $this->postJson('/api/carriers', [
            'name' => 'Samosir Marine Line',
            'code' => 'SML01',
            'mode' => 'SEA',
        ])->assertStatus(201);
    }
}
