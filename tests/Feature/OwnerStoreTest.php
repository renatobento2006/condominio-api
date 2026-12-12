<?php

namespace Tests\Feature;

use App\Models\Apartment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Registo de proprietários (POST /owners), usado na página "Novo proprietário" no React.
 */
class OwnerStoreTest extends TestCase
{
    use RefreshDatabase;

    private function dados(Apartment $apartment, array $outros = []): array
    {
        return [
            'name' => 'Sofia Ramos',
            'email' => 'sofia.ramos@condominio.pt',
            'password' => 'secret123',
            'apartment_id' => $apartment->id,
            ...$outros,
        ];
    }

    public function test_admin_regista_proprietario_e_ele_fica_associado_a_fracao(): void
    {
        $apartment = Apartment::factory()->create();
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));

        $this->postJson('/api/owners', $this->dados($apartment))
            ->assertCreated()
            ->assertJsonPath('owner.role', 'owner')
            ->assertJsonPath('apartment.owner.name', 'Sofia Ramos')
            ->assertJsonMissingPath('owner.password');

        $owner = User::where('email', 'sofia.ramos@condominio.pt')->firstOrFail();
        $this->assertSame($owner->id, $apartment->fresh()->user_id);
        $this->assertTrue(Hash::check('secret123', $owner->password)); // guardada com hash
    }

    public function test_nao_substitui_o_dono_de_uma_fracao_ocupada(): void
    {
        $dono = User::factory()->create(['role' => 'owner']);
        $apartment = Apartment::factory()->create(['user_id' => $dono->id]);
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));

        $this->postJson('/api/owners', $this->dados($apartment))
            ->assertUnprocessable()
            ->assertJsonPath('errors.apartment_id.0', 'Esta fração não existe ou já tem proprietário.');

        $this->assertSame($dono->id, $apartment->fresh()->user_id);
        $this->assertDatabaseMissing('users', ['email' => 'sofia.ramos@condominio.pt']);
    }

    public function test_nao_aceita_um_email_ja_registado(): void
    {
        User::factory()->create(['email' => 'sofia.ramos@condominio.pt']);
        $apartment = Apartment::factory()->create();
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));

        $this->postJson('/api/owners', $this->dados($apartment))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->assertNull($apartment->fresh()->user_id);
    }

    public function test_proprietario_nao_regista_proprietarios(): void
    {
        $apartment = Apartment::factory()->create();
        Sanctum::actingAs(User::factory()->create(['role' => 'owner']));

        $this->postJson('/api/owners', $this->dados($apartment))->assertForbidden();
    }
}
