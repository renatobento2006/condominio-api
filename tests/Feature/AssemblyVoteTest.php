<?php

namespace Tests\Feature;

use App\Models\Apartment;
use App\Models\Assembly;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssemblyVoteTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_vote_successfully()
    {
        // 1. Setup: Criar dados necessários
        $user = User::factory()->create();
        $apartment = Apartment::factory()->create(['user_id' => $user->id]);
        $assembly = Assembly::create([
            'title' => 'Assembleia Teste',
            'description' => 'Teste de descrição',
            'date' => now()->addDay(),
            'status' => 'open'
        ]);

        // 2. Ação: Votar
        $response = $this->actingAs($user)->postJson(route('assemblies.vote', $assembly), [
            'apartment_id' => $apartment->id,
            'vote' => 'favor'
        ]);

        // 3. Verificação
        $response->assertStatus(201);
        $this->assertDatabaseHas('votes', [
            'assembly_id' => $assembly->id,
            'apartment_id' => $apartment->id,
            'vote' => 'favor'
        ]);
    }

    public function test_user_cannot_vote_with_others_apartment()
    {
        // Setup: Um user tenta votar com o apartamento de outro
        $user = User::factory()->create(); // O "intruso"
        $owner = User::factory()->create(); // O dono real
        $apartment = Apartment::factory()->create(['user_id' => $owner->id]);
        $assembly = Assembly::create(['title' => 'Teste', 'description' => 'Desc', 'date' => now()->addDay()]);

        $response = $this->actingAs($user)->postJson(route('assemblies.vote', $assembly), [
            'apartment_id' => $apartment->id,
            'vote' => 'favor'
        ]);

        // Verifica que a Policy bloqueou o acesso
        $response->assertStatus(403); 
    }

    public function test_user_cannot_vote_twice_in_same_assembly()
    {
        // Setup
        $user = User::factory()->create();
        $apartment = Apartment::factory()->create(['user_id' => $user->id]);
        $assembly = Assembly::create(['title' => 'Teste', 'description' => 'Desc', 'date' => now()->addDay()]);

        // Vota a primeira vez
        $this->actingAs($user)->postJson(route('assemblies.vote', $assembly), [
            'apartment_id' => $apartment->id,
            'vote' => 'favor'
        ]);

        // Tenta votar a segunda vez
        $response = $this->actingAs($user)->postJson(route('assemblies.vote', $assembly), [
            'apartment_id' => $apartment->id,
            'vote' => 'contra'
        ]);

        // Verifica que o sistema bloqueou (o nosso abort(400))
        $response->assertStatus(400)
                 ->assertJsonPath('message', 'Este apartamento já votou nesta assembleia.');
    }
}