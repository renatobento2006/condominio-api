<?php

namespace Tests\Feature;

use App\Models\Assembly;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AssemblyListTest extends TestCase
{
    use RefreshDatabase;

    private function novaAssembleia(string $titulo): Assembly
    {
        return Assembly::create([
            'title' => $titulo,
            'description' => 'Ordem de trabalhos',
            'date' => now()->addWeek(),
            'status' => 'open',
        ]);
    }

    public function test_listagem_exige_token(): void
    {
        $this->getJson('/api/assemblies')->assertStatus(401);
    }

    public function test_listagem_devolve_assembleias(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->novaAssembleia('Assembleia Ordinária');
        $this->novaAssembleia('Assembleia Extraordinária');

        $this->getJson('/api/assemblies')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonStructure(['data' => [['id', 'title', 'date', 'status', 'votes_count']]]);
    }

    public function test_listagem_vazia_devolve_array_vazio(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/assemblies')->assertOk()->assertExactJson(['data' => []]);
    }

    public function test_detalhe_devolve_uma_assembleia(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $assembly = $this->novaAssembleia('Obras no telhado');

        $this->getJson("/api/assemblies/{$assembly->id}")
            ->assertOk()
            ->assertJsonPath('data.title', 'Obras no telhado')
            ->assertJsonPath('data.votes_count', 0);
    }

    public function test_detalhe_inexistente_devolve_404(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/assemblies/999')->assertNotFound();
    }
}
