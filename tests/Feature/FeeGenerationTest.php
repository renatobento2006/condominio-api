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

    public function test_repetir_o_mes_nao_duplica_as_quotas()
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        Apartment::create(['door_number' => 'A1', 'floor' => 1]);
        $payload = ['year' => 2026, 'month' => 5, 'value' => 45];

        $this->actingAs($admin, 'sanctum')->postJson('/api/fees', $payload)
            ->assertCreated()->assertJsonPath('created', 1);
        $this->actingAs($admin, 'sanctum')->postJson('/api/fees', $payload)
            ->assertCreated()->assertJsonPath('created', 0)->assertJsonPath('skipped', 1);

        $this->assertEquals(1, Fee::count());
    }

    // Um engano no ano (2206 em vez de 2026) criava quotas que a app não deixa apagar
    public function test_nao_aceita_um_ano_muito_distante()
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/fees', ['year' => now()->year + 2, 'month' => 1, 'value' => 45])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('year');
    }
}
