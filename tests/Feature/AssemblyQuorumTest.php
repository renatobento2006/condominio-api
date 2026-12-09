<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Apartment;
use App\Models\Assembly;
use App\Models\Vote;
use Illuminate\Foundation\Testing\RefreshDatabase;

class AssemblyQuorumTest extends TestCase
{
    use RefreshDatabase;

    public function test_assembly_results_reflect_quorum()
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $apartments = [];
        for ($i = 1; $i <= 5; $i++) {
            $apartments[] = Apartment::create(['door_number' => 'A'.$i, 'floor' => $i]);
        }
        $assembly = Assembly::create([
            'title' => 'Test',
            'description' => 'Desc',
            'date' => now(),
        ]);

        // Cast 2 votes (quorum for 5 is floor(5/2)+1 = 3)
        Vote::create(['assembly_id' => $assembly->id, 'apartment_id' => $apartments[0]->id, 'vote' => 'favor']);
        Vote::create(['assembly_id' => $assembly->id, 'apartment_id' => $apartments[1]->id, 'vote' => 'contra']);

        $response = $this->actingAs($admin, 'sanctum')->getJson('/api/assemblies/'.$assembly->id.'/results');

        $response->assertStatus(200);
        $data = $response->json('data');

        $this->assertFalse($data['quorum_validation']['quorum_achieved']);

        // Lista de frações: todas aparecem, só as duas primeiras votaram (sem o sentido do voto)
        $this->assertCount(5, $data['fractions']);
        $this->assertSame([true, true, false, false, false], array_column($data['fractions'], 'voted'));
        $this->assertArrayNotHasKey('vote', $data['fractions'][0]);

        // Add another vote to reach quorum
        Vote::create(['assembly_id' => $assembly->id, 'apartment_id' => $apartments[2]->id, 'vote' => 'favor']);

        $response2 = $this->actingAs($admin, 'sanctum')->getJson('/api/assemblies/'.$assembly->id.'/results');
        $response2->assertStatus(200);
        $data2 = $response2->json('data');

        $this->assertTrue($data2['quorum_validation']['quorum_achieved']);
    }
}
