<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

class RBACTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_apartment(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $response = $this->actingAs($admin, 'sanctum')->postJson('/api/apartments', [
            'door_number' => '1A',
            'floor' => 1,
        ]);

        $response->assertStatus(201);
    }

    public function test_owner_cannot_create_apartment(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_OWNER]);

        $response = $this->actingAs($owner, 'sanctum')->postJson('/api/apartments', [
            'door_number' => '2B',
            'floor' => 2,
        ]);

        $response->assertStatus(403);
    }
}
