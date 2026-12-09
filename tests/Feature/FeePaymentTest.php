<?php

namespace Tests\Feature;

use App\Models\Apartment;
use App\Models\Fee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Pagamento de quotas (POST /fees/{fee}/pay), usado na página da fração no React.
 */
class FeePaymentTest extends TestCase
{
    use RefreshDatabase;

    private function quotaDoProprietario(User $owner, float $pago = 0): Fee
    {
        $apartment = Apartment::factory()->create(['user_id' => $owner->id]);

        return Fee::create([
            'apartment_id' => $apartment->id,
            'year' => 2026,
            'month' => 12,
            'value' => 45,
            'description' => 'Quota de 12/2026',
            'amount_paid' => $pago,
            'status' => 'pending',
        ]);
    }

    public function test_proprietario_paga_parte_da_sua_quota(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $fee = $this->quotaDoProprietario($owner);
        Sanctum::actingAs($owner);

        $this->postJson('/api/fees/'.$fee->id.'/pay', ['amount_paid' => 20])
            ->assertOk()
            ->assertJsonPath('fee.amount_paid', '20.00')
            ->assertJsonPath('fee.debt', '25.00')
            ->assertJsonPath('fee.status', 'pending');
    }

    public function test_pagar_o_que_falta_marca_a_quota_como_paga(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $fee = $this->quotaDoProprietario($owner, 20);
        Sanctum::actingAs($owner);

        $this->postJson('/api/fees/'.$fee->id.'/pay', ['amount_paid' => 25])
            ->assertOk()
            ->assertJsonPath('fee.status', 'paid')
            ->assertJsonPath('fee.debt', '0.00');
    }

    public function test_nao_aceita_mais_do_que_o_valor_em_falta(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $fee = $this->quotaDoProprietario($owner, 20);
        Sanctum::actingAs($owner);

        $this->postJson('/api/fees/'.$fee->id.'/pay', ['amount_paid' => 30])
            ->assertStatus(422)
            ->assertJsonPath('errors.amount_paid.0', 'Só faltam 25,00 € para pagar esta quota.');

        $this->assertEquals(20, $fee->fresh()->amount_paid);
    }

    public function test_vizinho_recebe_403_e_nao_fica_a_saber_a_divida(): void
    {
        $fee = $this->quotaDoProprietario(User::factory()->create(['role' => 'owner']));
        Sanctum::actingAs(User::factory()->create(['role' => 'owner']));

        $this->postJson('/api/fees/'.$fee->id.'/pay', ['amount_paid' => 999])
            ->assertStatus(403)
            ->assertJsonMissingPath('errors');
    }

    public function test_sem_valor_devolve_422_com_o_nome_do_campo_em_portugues(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $fee = $this->quotaDoProprietario($owner);
        Sanctum::actingAs($owner);

        $this->postJson('/api/fees/'.$fee->id.'/pay', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['amount_paid' => 'valor a pagar']);
    }

    public function test_quota_ja_paga_devolve_400(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $fee = $this->quotaDoProprietario($owner, 45);
        $fee->update(['status' => 'paid']);
        Sanctum::actingAs($owner);

        $this->postJson('/api/fees/'.$fee->id.'/pay', ['amount_paid' => 10])
            ->assertStatus(400)
            ->assertJsonPath('message', 'Esta quota já se encontra totalmente paga.');
    }
}
