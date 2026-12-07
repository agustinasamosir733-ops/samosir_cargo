<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebPagesSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_authenticated_blade_pages_render_without_errors(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@samosircargo.test')->firstOrFail();
        $operator = User::where('email', 'operator@samosircargo.test')->firstOrFail();
        $customer = User::where('email', 'customer@samosircargo.test')->firstOrFail();

        // Admin pages
        $adminRoutes = [
            '/dashboard',
            '/shipments',
            '/shipments/create',
            '/shipments/1',
            '/shipments/1/edit',
            '/tracking',
            '/carriers',
            '/locations',
            '/exceptions',
            '/notifications',
            '/reports',
            '/users',
            '/audit-logs',
            '/settings',
        ];

        foreach ($adminRoutes as $uri) {
            $this->actingAs($admin)->get($uri)->assertStatus(200);
        }

        // Operator pages
        foreach (['/dashboard', '/shipments', '/tracking', '/carriers', '/locations', '/exceptions', '/notifications', '/reports'] as $uri) {
            $this->actingAs($operator)->get($uri)->assertStatus(200);
        }

        // Customer pages
        foreach (['/dashboard', '/shipments', '/tracking', '/exceptions', '/notifications'] as $uri) {
            $this->actingAs($customer)->get($uri)->assertStatus(200);
        }
    }
}
