<?php

namespace Tests\Feature;

use App\Models\Apartment;
use App\Models\Incident;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Ocorrências: listar, registar e mudar o estado (páginas "Ocorrências" no React).
 */
class IncidentTest extends TestCase
{
    use RefreshDatabase;

    private function ocorrenciaDe(?User $owner, string $titulo = 'Lâmpada fundida'): Incident
    {
        return Incident::create([
            'apartment_id' => Apartment::factory()->create(['user_id' => $owner?->id])->id,
            'title' => $titulo,
            'description' => 'A lâmpada do hall não acende.',
            'status' => 'open',
        ]);
    }

    public function test_proprietario_so_ve_as_ocorrencias_das_suas_fracoes(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $minha = $this->ocorrenciaDe($owner);
        $this->ocorrenciaDe(User::factory()->create(['role' => 'owner']), 'De outra pessoa');
        Sanctum::actingAs($owner);

        $this->getJson('/api/incidents')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $minha->id)
            ->assertJsonPath('data.0.door_number', $minha->apartment->door_number);
    }

    public function test_admin_ve_todas_com_as_mais_recentes_primeiro(): void
    {
        $this->ocorrenciaDe(null, 'Antiga');
        $this->ocorrenciaDe(null, 'Recente');
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));

        $this->getJson('/api/incidents')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.title', 'Recente');
    }

    public function test_proprietario_regista_ocorrencia_que_fica_aberta(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $apartment = Apartment::factory()->create(['user_id' => $owner->id]);
        Sanctum::actingAs($owner);

        $this->postJson('/api/incidents', [
            'apartment_id' => $apartment->id,
            'title' => 'Porta não fecha',
            'description' => 'A mola está partida.',
        ])->assertCreated()->assertJsonPath('incident.status', 'open');
    }

    public function test_proprietario_nao_regista_na_fracao_de_outro(): void
    {
        $apartment = Apartment::factory()->create();
        Sanctum::actingAs(User::factory()->create(['role' => 'owner']));

        $this->postJson('/api/incidents', [
            'apartment_id' => $apartment->id,
            'title' => 'Porta não fecha',
            'description' => 'A mola está partida.',
        ])->assertForbidden();
    }

    public function test_admin_muda_o_estado(): void
    {
        $incident = $this->ocorrenciaDe(null);
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));

        $this->patchJson('/api/incidents/'.$incident->id, ['status' => 'resolved'])
            ->assertOk()
            ->assertJsonPath('data.status', 'resolved');

        $this->assertSame('resolved', $incident->fresh()->status);
    }

    public function test_estado_desconhecido_da_422(): void
    {
        $incident = $this->ocorrenciaDe(null);
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));

        $this->patchJson('/api/incidents/'.$incident->id, ['status' => 'apagada'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');
    }

    public function test_proprietario_nao_muda_o_estado_nem_da_sua(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $incident = $this->ocorrenciaDe($owner);
        Sanctum::actingAs($owner);

        $this->patchJson('/api/incidents/'.$incident->id, ['status' => 'resolved'])->assertForbidden();
        $this->assertSame('open', $incident->fresh()->status);
    }
}
