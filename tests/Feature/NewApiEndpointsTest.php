<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Notification;
use App\Models\Setting;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\ShipmentItem;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class NewApiEndpointsTest extends TestCase
{
    use RefreshDatabase;

    // ─────────────────────────────────────────────────────────────────────────
    // Fixtures
    // ─────────────────────────────────────────────────────────────────────────

    private function fixtures(): array
    {
        $admin    = User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]);
        $operator = User::factory()->create(['role' => User::ROLE_LOGISTICS_OPERATOR]);
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $carrier  = Carrier::factory()->create(['code' => 'TESTA', 'name' => 'Test Air']);
        $origin   = Location::factory()->create(['code' => 'TSORG', 'name' => 'Test Origin']);
        $dest     = Location::factory()->create(['code' => 'TSDST', 'name' => 'Test Dest']);

        $shipment = Shipment::factory()->create([
            'customer_id'            => $customer->id,
            'carrier_id'             => $carrier->id,
            'origin_location_id'     => $origin->id,
            'destination_location_id'=> $dest->id,
            'created_by'             => $operator->id,
            'status'                 => Shipment::STATUS_IN_TRANSIT,
        ]);

        return compact('admin', 'operator', 'customer', 'carrier', 'origin', 'dest', 'shipment');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 1. Dashboard Stats
    // ─────────────────────────────────────────────────────────────────────────

    public function test_dashboard_stats_returns_summary_for_admin(): void
    {
        $f = $this->fixtures();
        Sanctum::actingAs($f['admin']);

        $res = $this->getJson('/api/dashboard/stats');
        $res->assertOk()->assertJsonStructure([
            'summary' => [
                'total_shipments',
                'in_transit',
                'delivered',
                'delayed',
                'created',
                'booked',
                'picked_up',
                'open_exceptions',
                'delay_rate',
                'exception_rate',
            ],
        ]);

        $this->assertEquals(1, $res->json('summary.total_shipments'));
        $this->assertEquals(1, $res->json('summary.in_transit'));
    }

    public function test_dashboard_stats_scoped_for_customer(): void
    {
        $f = $this->fixtures();

        // Another shipment belonging to a different customer
        $other = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        Shipment::factory()->create([
            'customer_id'            => $other->id,
            'carrier_id'             => $f['carrier']->id,
            'origin_location_id'     => $f['origin']->id,
            'destination_location_id'=> $f['dest']->id,
            'created_by'             => $f['operator']->id,
        ]);

        Sanctum::actingAs($f['customer']);
        $res = $this->getJson('/api/dashboard/stats');
        $res->assertOk();

        // Customer must see only their own shipment (count = 1)
        $this->assertEquals(1, $res->json('summary.total_shipments'));
    }

    public function test_dashboard_chart_by_status(): void
    {
        $f = $this->fixtures();
        Sanctum::actingAs($f['admin']);

        $this->getJson('/api/dashboard/chart/status')
            ->assertOk()
            ->assertJsonStructure(['data' => [['status', 'count']]]);
    }

    public function test_dashboard_chart_by_carrier(): void
    {
        $f = $this->fixtures();
        Sanctum::actingAs($f['admin']);

        $res = $this->getJson('/api/dashboard/chart/carrier');
        $res->assertOk()->assertJsonStructure(['data']);
    }

    public function test_dashboard_delay_trend(): void
    {
        $f = $this->fixtures();
        Sanctum::actingAs($f['admin']);

        $res = $this->getJson('/api/dashboard/chart/delay?days=7');
        $res->assertOk()->assertJsonStructure(['data', 'days']);
        $this->assertEquals(7, $res->json('days'));
    }

    public function test_dashboard_recent_activity_admin_only(): void
    {
        $f = $this->fixtures();

        // Operator forbidden
        Sanctum::actingAs($f['operator']);
        $this->getJson('/api/dashboard/recent-activity')->assertForbidden();

        // Admin allowed
        Sanctum::actingAs($f['admin']);
        $this->getJson('/api/dashboard/recent-activity')->assertOk()->assertJsonStructure(['data']);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 2. Notifications
    // ─────────────────────────────────────────────────────────────────────────

    public function test_notifications_index_returns_own_notifications(): void
    {
        $f = $this->fixtures();

        Notification::factory()->create([
            'user_id'     => $f['customer']->id,
            'shipment_id' => $f['shipment']->id,
            'type'        => 'SHIPMENT_CREATED',
            'title'       => 'Test',
            'message'     => 'Test message',
        ]);

        // Another user's notification — must NOT be visible
        Notification::factory()->create([
            'user_id' => $f['admin']->id,
            'type'    => 'TEST',
            'title'   => 'Admin notif',
            'message' => 'Hidden',
        ]);

        Sanctum::actingAs($f['customer']);
        $res = $this->getJson('/api/notifications');
        $res->assertOk()->assertJsonStructure(['data', 'unread_count']);

        // Only the customer's own notification returned
        $this->assertCount(1, $res->json('data.data'));
    }

    public function test_notification_unread_count_endpoint(): void
    {
        $f = $this->fixtures();

        Notification::factory()->create([
            'user_id' => $f['customer']->id,
            'type'    => 'T', 'title' => 'T', 'message' => 'T',
        ]);
        Notification::factory()->create([
            'user_id' => $f['customer']->id,
            'type'    => 'T', 'title' => 'T', 'message' => 'T',
            'read_at' => now(),
        ]);

        Sanctum::actingAs($f['customer']);
        $res = $this->getJson('/api/notifications/unread-count');
        $res->assertOk()->assertJson(['unread_count' => 1]);
    }

    public function test_mark_notification_read(): void
    {
        $f = $this->fixtures();

        $notif = Notification::factory()->create([
            'user_id' => $f['customer']->id,
            'type'    => 'T', 'title' => 'T', 'message' => 'T',
        ]);

        Sanctum::actingAs($f['customer']);
        $res = $this->patchJson("/api/notifications/{$notif->id}");
        $res->assertOk()->assertJsonPath('message', 'Notification marked as read.');
        $this->assertNotNull($notif->fresh()->read_at);
    }

    public function test_cannot_read_another_users_notification(): void
    {
        $f = $this->fixtures();

        $notif = Notification::factory()->create([
            'user_id' => $f['admin']->id,
            'type'    => 'T', 'title' => 'T', 'message' => 'T',
        ]);

        Sanctum::actingAs($f['customer']);
        $this->patchJson("/api/notifications/{$notif->id}")->assertForbidden();
    }

    public function test_mark_all_notifications_read(): void
    {
        $f = $this->fixtures();

        Notification::factory()->count(3)->create([
            'user_id' => $f['customer']->id,
            'type'    => 'T', 'title' => 'T', 'message' => 'T',
        ]);

        Sanctum::actingAs($f['customer']);
        $res = $this->postJson('/api/notifications/mark-all-read');
        $res->assertOk()->assertJsonPath('marked_count', 3);
    }

    public function test_delete_notification(): void
    {
        $f = $this->fixtures();

        $notif = Notification::factory()->create([
            'user_id' => $f['customer']->id,
            'type'    => 'T', 'title' => 'T', 'message' => 'T',
        ]);

        Sanctum::actingAs($f['customer']);
        $this->deleteJson("/api/notifications/{$notif->id}")->assertOk();
        $this->assertDatabaseMissing('notifications', ['id' => $notif->id]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 3. User Management (admin only)
    // ─────────────────────────────────────────────────────────────────────────

    public function test_user_list_accessible_only_by_admin(): void
    {
        $f = $this->fixtures();

        Sanctum::actingAs($f['operator']);
        $this->getJson('/api/users')->assertForbidden();

        Sanctum::actingAs($f['customer']);
        $this->getJson('/api/users')->assertForbidden();

        Sanctum::actingAs($f['admin']);
        $this->getJson('/api/users')->assertOk();
    }

    public function test_admin_can_create_user(): void
    {
        $f = $this->fixtures();
        Sanctum::actingAs($f['admin']);

        $res = $this->postJson('/api/users', [
            'name'                  => 'New Operator',
            'email'                 => 'newop@test.local',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
            'role'                  => User::ROLE_LOGISTICS_OPERATOR,
        ]);

        $res->assertStatus(201)->assertJsonPath('data.email', 'newop@test.local');
        $this->assertDatabaseHas('users', ['email' => 'newop@test.local']);
    }

    public function test_admin_can_update_user(): void
    {
        $f = $this->fixtures();
        Sanctum::actingAs($f['admin']);

        $res = $this->patchJson("/api/users/{$f['customer']->id}", [
            'name' => 'Updated Name',
        ]);

        $res->assertOk()->assertJsonPath('data.name', 'Updated Name');
    }

    public function test_admin_can_toggle_user_active_status(): void
    {
        $f = $this->fixtures();
        Sanctum::actingAs($f['admin']);

        $initial = $f['customer']->is_active;
        $res = $this->patchJson("/api/users/{$f['customer']->id}/toggle-active");
        $res->assertOk()->assertJsonPath('is_active', ! $initial);
    }

    public function test_admin_cannot_delete_own_account(): void
    {
        $f = $this->fixtures();
        Sanctum::actingAs($f['admin']);

        $this->deleteJson("/api/users/{$f['admin']->id}")->assertStatus(422);
    }

    public function test_admin_can_delete_another_user(): void
    {
        $f = $this->fixtures();

        $target = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        Sanctum::actingAs($f['admin']);

        $this->deleteJson("/api/users/{$target->id}")->assertOk();
        $this->assertDatabaseMissing('users', ['id' => $target->id]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 4. Audit Logs (admin only)
    // ─────────────────────────────────────────────────────────────────────────

    public function test_audit_logs_accessible_only_by_admin(): void
    {
        $f = $this->fixtures();

        Sanctum::actingAs($f['operator']);
        $this->getJson('/api/audit-logs')->assertForbidden();

        Sanctum::actingAs($f['admin']);
        $this->getJson('/api/audit-logs')->assertOk();
    }

    public function test_audit_log_show_returns_single_record(): void
    {
        $f = $this->fixtures();

        $log = AuditLog::create([
            'user_id'     => $f['admin']->id,
            'action'      => 'TEST_ACTION',
            'entity_type' => 'Shipment',
            'entity_id'   => $f['shipment']->id,
            'created_at'  => now(),
        ]);

        Sanctum::actingAs($f['admin']);
        $res = $this->getJson("/api/audit-logs/{$log->id}");
        $res->assertOk()->assertJsonPath('data.action', 'TEST_ACTION');
    }

    public function test_audit_logs_can_be_filtered_by_action(): void
    {
        $f = $this->fixtures();

        AuditLog::create([
            'user_id' => $f['admin']->id, 'action' => 'SHIP_CREATED',
            'entity_type' => 'Shipment', 'created_at' => now(),
        ]);
        AuditLog::create([
            'user_id' => $f['admin']->id, 'action' => 'USER_DELETED',
            'entity_type' => 'User', 'created_at' => now(),
        ]);

        Sanctum::actingAs($f['admin']);
        $res = $this->getJson('/api/audit-logs?action=SHIP_CREATED');
        $res->assertOk();

        // response()->json($paginator) serializes as {current_page, data:[...], ...}
        // So top-level key 'data' is the paginator array; items are inside 'data.data'
        $json  = $res->json();
        // The paginator is returned directly, so $json has 'current_page' at root
        $rows  = $json['data'] ?? [];   // paginator items
        $this->assertIsArray($rows);
        $this->assertNotEmpty($rows);
        foreach ($rows as $item) {
            $this->assertEquals('SHIP_CREATED', $item['action']);
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 5. Settings (admin only)
    // ─────────────────────────────────────────────────────────────────────────

    public function test_settings_readable_by_admin(): void
    {
        $f = $this->fixtures();
        Sanctum::actingAs($f['admin']);

        $this->getJson('/api/settings')->assertOk()->assertJsonStructure(['data']);
    }

    public function test_settings_forbidden_for_non_admin(): void
    {
        $f = $this->fixtures();

        Sanctum::actingAs($f['operator']);
        $this->getJson('/api/settings')->assertForbidden();
    }

    public function test_admin_can_upsert_setting(): void
    {
        $f = $this->fixtures();
        Sanctum::actingAs($f['admin']);

        $res = $this->putJson('/api/settings/delay_low_max_hours', [
            'value'       => '8',
            'description' => 'Low delay threshold',
        ]);

        $res->assertOk()->assertJsonPath('data.key', 'delay_low_max_hours');
        $this->assertDatabaseHas('settings', ['key' => 'delay_low_max_hours', 'value' => '8']);
    }

    public function test_admin_can_delete_setting(): void
    {
        $f = $this->fixtures();
        Setting::setValue('test_key', 'test_value');

        Sanctum::actingAs($f['admin']);
        $this->deleteJson('/api/settings/test_key')->assertOk();
        $this->assertDatabaseMissing('settings', ['key' => 'test_key']);
    }

    public function test_setting_show_returns_404_for_nonexistent_key(): void
    {
        $f = $this->fixtures();
        Sanctum::actingAs($f['admin']);

        $this->getJson('/api/settings/nonexistent_key')->assertNotFound();
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 6. Shipment Items
    // ─────────────────────────────────────────────────────────────────────────

    public function test_operator_can_add_item_to_shipment(): void
    {
        $f = $this->fixtures();
        Sanctum::actingAs($f['operator']);

        $res = $this->postJson("/api/shipments/{$f['shipment']->id}/items", [
            'name'     => 'Electronics',
            'quantity' => 5,
            'weight'   => 2.5,
            'unit'     => 'PCS',
        ]);

        $res->assertStatus(201)->assertJsonPath('data.name', 'Electronics');
        $this->assertDatabaseHas('shipment_items', ['name' => 'Electronics', 'shipment_id' => $f['shipment']->id]);
    }

    public function test_customer_can_view_items_of_own_shipment(): void
    {
        $f = $this->fixtures();

        ShipmentItem::factory()->create(['shipment_id' => $f['shipment']->id, 'name' => 'Books']);

        Sanctum::actingAs($f['customer']);
        $res = $this->getJson("/api/shipments/{$f['shipment']->id}/items");
        $res->assertOk()->assertJsonStructure(['data']);
    }

    public function test_operator_can_update_item(): void
    {
        $f = $this->fixtures();

        $item = ShipmentItem::factory()->create([
            'shipment_id' => $f['shipment']->id,
            'name'        => 'Original Item',
            'quantity'    => 1,
        ]);

        Sanctum::actingAs($f['operator']);
        $res = $this->patchJson("/api/shipments/{$f['shipment']->id}/items/{$item->id}", [
            'name'     => 'Updated Item',
            'quantity' => 10,
        ]);

        $res->assertOk()->assertJsonPath('data.name', 'Updated Item');
        $this->assertEquals(10, $item->fresh()->quantity);
    }

    public function test_operator_can_delete_item(): void
    {
        $f = $this->fixtures();

        $item = ShipmentItem::factory()->create(['shipment_id' => $f['shipment']->id, 'name' => 'ToDelete']);

        Sanctum::actingAs($f['operator']);
        $this->deleteJson("/api/shipments/{$f['shipment']->id}/items/{$item->id}")->assertOk();
        $this->assertDatabaseMissing('shipment_items', ['id' => $item->id]);
    }

    public function test_item_belonging_check_prevents_cross_shipment_access(): void
    {
        $f = $this->fixtures();

        $otherShipment = Shipment::factory()->create([
            'customer_id'            => $f['customer']->id,
            'carrier_id'             => $f['carrier']->id,
            'origin_location_id'     => $f['origin']->id,
            'destination_location_id'=> $f['dest']->id,
            'created_by'             => $f['operator']->id,
        ]);
        $item = ShipmentItem::factory()->create(['shipment_id' => $otherShipment->id, 'name' => 'OtherItem']);

        // Try to access item via wrong shipment
        Sanctum::actingAs($f['operator']);
        $this->getJson("/api/shipments/{$f['shipment']->id}/items/{$item->id}")->assertNotFound();
    }

    public function test_item_requires_name_and_quantity(): void
    {
        $f = $this->fixtures();
        Sanctum::actingAs($f['operator']);

        $this->postJson("/api/shipments/{$f['shipment']->id}/items", [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'quantity']);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 7. Public Tracking (no auth)
    // ─────────────────────────────────────────────────────────────────────────

    public function test_public_track_returns_shipment_data_without_auth(): void
    {
        $f = $this->fixtures();

        $res = $this->getJson("/api/track/{$f['shipment']->shipment_number}");

        $res->assertOk()->assertJsonStructure([
            'data' => [
                'shipment_number',
                'status',
                'carrier',
                'origin',
                'destination',
                'tracking_timeline',
                'active_exceptions',
            ],
            'eta_evaluation',
        ]);
    }

    public function test_public_track_returns_404_for_unknown_number(): void
    {
        $this->getJson('/api/track/INVALID-9999')->assertNotFound();
    }

    public function test_public_track_is_case_insensitive(): void
    {
        $f = $this->fixtures();
        $lower = strtolower($f['shipment']->shipment_number);

        $this->getJson("/api/track/{$lower}")->assertOk();
    }

    public function test_public_track_does_not_expose_customer_pii(): void
    {
        $f = $this->fixtures();

        $res = $this->getJson("/api/track/{$f['shipment']->shipment_number}");

        // Must not contain customer email or sensitive data
        $json = $res->getContent();
        $this->assertStringNotContainsString($f['customer']->email, $json);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 8. GPS Webhook (IoT — API Key auth)
    // ─────────────────────────────────────────────────────────────────────────

    private function gpsKey(): string
    {
        return 'samosir-gps-webhook-dev-key-2026';
    }

    public function test_gps_webhook_rejected_without_api_key(): void
    {
        $this->postJson('/api/webhook/gps', [])->assertUnauthorized();
    }

    public function test_gps_webhook_rejected_with_wrong_key(): void
    {
        $this->postJson('/api/webhook/gps', [], ['X-GPS-API-Key' => 'wrong-key'])
            ->assertUnauthorized();
    }

    public function test_gps_webhook_records_tracking_event(): void
    {
        $f = $this->fixtures();

        $res = $this->postJson('/api/webhook/gps', [
            'shipment_number' => $f['shipment']->shipment_number,
            'latitude'        => -6.2088,
            'longitude'       => 106.8456,
            'location_name'   => 'Jakarta Hub',
            'device_id'       => 'TRUCK-001',
        ], ['X-GPS-API-Key' => $this->gpsKey()]);

        $res->assertStatus(201)
            ->assertJsonPath('message', 'GPS position recorded.')
            ->assertJsonPath('shipment', $f['shipment']->shipment_number);

        $this->assertDatabaseHas('tracking_events', [
            'shipment_id'     => $f['shipment']->id,
            'tracking_source' => TrackingEvent::SOURCE_GPS_REALTIME,
            'is_simulation'   => 0,
            'location_name'   => 'Jakarta Hub',
        ]);
    }

    public function test_gps_webhook_returns_404_for_unknown_shipment(): void
    {
        $this->postJson('/api/webhook/gps', [
            'shipment_number' => 'NONEXISTENT-0000',
            'latitude'        => -6.2088,
            'longitude'       => 106.8456,
        ], ['X-GPS-API-Key' => $this->gpsKey()])->assertNotFound();
    }

    public function test_gps_webhook_validates_coordinates(): void
    {
        $f = $this->fixtures();

        $this->postJson('/api/webhook/gps', [
            'shipment_number' => $f['shipment']->shipment_number,
            'latitude'        => 999,   // invalid
            'longitude'       => 106.8,
        ], ['X-GPS-API-Key' => $this->gpsKey()])->assertUnprocessable();
    }

    public function test_gps_batch_webhook_processes_multiple_pings(): void
    {
        $f = $this->fixtures();

        $res = $this->postJson('/api/webhook/gps/batch', [
            'pings' => [
                [
                    'shipment_number' => $f['shipment']->shipment_number,
                    'latitude'        => -6.2088,
                    'longitude'       => 106.8456,
                    'device_id'       => 'TRUCK-001',
                ],
                [
                    'shipment_number' => 'GHOST-9999',
                    'latitude'        => -7.0,
                    'longitude'       => 110.0,
                ],
            ],
        ], ['X-GPS-API-Key' => $this->gpsKey()]);

        $res->assertStatus(201)
            ->assertJsonPath('recorded', 1)
            ->assertJsonPath('failed', 1);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 9. Carrier CRUD
    // ─────────────────────────────────────────────────────────────────────────

    public function test_admin_can_view_carrier_detail(): void
    {
        $f = $this->fixtures();
        Sanctum::actingAs($f['admin']);

        $this->getJson("/api/carriers/{$f['carrier']->id}")
            ->assertOk()
            ->assertJsonPath('data.code', $f['carrier']->code);
    }

    public function test_admin_can_update_carrier(): void
    {
        $f = $this->fixtures();
        Sanctum::actingAs($f['admin']);

        $res = $this->patchJson("/api/carriers/{$f['carrier']->id}", [
            'name' => 'Updated Carrier Name',
        ]);

        $res->assertOk()->assertJsonPath('data.name', 'Updated Carrier Name');
    }

    public function test_carrier_delete_blocked_when_shipments_exist(): void
    {
        $f = $this->fixtures();
        Sanctum::actingAs($f['admin']);

        // $f['carrier'] has a shipment
        $this->deleteJson("/api/carriers/{$f['carrier']->id}")->assertStatus(422);
    }

    public function test_admin_can_delete_carrier_without_shipments(): void
    {
        $f = $this->fixtures();
        $freeCarrier = Carrier::factory()->create(['code' => 'FREE1']);

        Sanctum::actingAs($f['admin']);
        $this->deleteJson("/api/carriers/{$freeCarrier->id}")->assertOk();
        $this->assertDatabaseMissing('carriers', ['id' => $freeCarrier->id]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 10. Location CRUD
    // ─────────────────────────────────────────────────────────────────────────

    public function test_admin_can_view_location_detail(): void
    {
        $f = $this->fixtures();
        Sanctum::actingAs($f['admin']);

        $this->getJson("/api/locations/{$f['origin']->id}")
            ->assertOk()
            ->assertJsonPath('data.code', $f['origin']->code);
    }

    public function test_admin_can_update_location(): void
    {
        $f = $this->fixtures();
        Sanctum::actingAs($f['admin']);

        $res = $this->patchJson("/api/locations/{$f['origin']->id}", [
            'name' => 'Updated Location',
        ]);

        $res->assertOk()->assertJsonPath('data.name', 'Updated Location');
    }

    public function test_location_delete_blocked_when_shipments_exist(): void
    {
        $f = $this->fixtures();
        Sanctum::actingAs($f['admin']);

        $this->deleteJson("/api/locations/{$f['origin']->id}")->assertStatus(422);
    }

    public function test_admin_can_delete_location_without_shipments(): void
    {
        $f = $this->fixtures();
        $freeLocation = Location::factory()->create(['code' => 'FREE1']);

        Sanctum::actingAs($f['admin']);
        $this->deleteJson("/api/locations/{$freeLocation->id}")->assertOk();
        $this->assertDatabaseMissing('locations', ['id' => $freeLocation->id]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 11. Unauthenticated access is blocked
    // ─────────────────────────────────────────────────────────────────────────

    public function test_all_authenticated_endpoints_require_auth(): void
    {
        $endpoints = [
            ['GET',    '/api/dashboard/stats'],
            ['GET',    '/api/notifications'],
            ['GET',    '/api/users'],
            ['GET',    '/api/audit-logs'],
            ['GET',    '/api/settings'],
        ];

        foreach ($endpoints as [$method, $uri]) {
            $this->json($method, $uri)->assertUnauthorized();
        }
    }
}
