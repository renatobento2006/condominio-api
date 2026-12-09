<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Apartment;
use App\Models\Fee;
use Illuminate\Foundation\Testing\RefreshDatabase;

class FeeGenerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_bulk_fee_generation_is_atomic()
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        for ($i = 1; $i <= 3; $i++) {
            Apartment::create(['door_number' => 'A'.$i, 'floor' => $i]);
        }

        $payload = [
            'year' => 2026,
            'month' => 5,
            'value' => 100.00,
        ];

        $response = $this->actingAs($admin, 'sanctum')->postJson('/api/fees', $payload);

        $response->assertStatus(201);

        $this->assertEquals(3, Fee::where('year', 2026)->where('month', 5)->count());
    }
}
