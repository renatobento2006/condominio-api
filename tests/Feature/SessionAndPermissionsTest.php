<?php

namespace Tests\Feature;

use App\Models\Apartment;
use App\Models\Assembly;
use App\Models\Fee;
use App\Models\User;
use App\Models\Vote;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Testes das rotas usadas pelo front-end React:
 * sessão (login, /user, /logout), permissões por papel e encerrar assembleias.
 */
class SessionAndPermissionsTest extends TestCase
{
    use RefreshDatabase;

    // ---------- Sessão ----------

    public function test_login_devolve_token_e_utilizador(): void
    {
        User::factory()->create(['email' => 'ana@condominio.pt', 'password' => 'secret123', 'role' => 'owner']);

        $this->postJson('/api/login', ['email' => 'ana@condominio.pt', 'password' => 'secret123'])
            ->assertOk()
            ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email', 'role']])
            ->assertJsonPath('user.role', 'owner');
    }

    public function test_login_com_password_errada_devolve_401(): void
    {
        User::factory()->create(['email' => 'ana@condominio.pt', 'password' => 'secret123']);

        $this->postJson('/api/login', ['email' => 'ana@condominio.pt', 'password' => 'errada'])
            ->assertStatus(401);
    }

    public function test_login_sem_campos_devolve_422_com_erros_por_campo(): void
    {
        $this->postJson('/api/login', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_user_devolve_o_dono_do_token(): void
    {
        $user = User::factory()->create(['name' => 'Ana Ferreira']);
        Sanctum::actingAs($user);

        $this->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('data.name', 'Ana Ferreira');
    }

    public function test_user_sem_token_devolve_401(): void
    {
        $this->getJson('/api/user')->assertStatus(401);
    }

    public function test_logout_invalida_o_token(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('teste')->plainTextToken;

        $this->withToken($token)->postJson('/api/logout')->assertNoContent();

        // O token foi apagado da base de dados: o pedido seguinte já não é autenticado
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/user')->assertStatus(401);
    }

    // ---------- Permissões (RBAC) ----------

    public function test_proprietario_nao_pode_convocar_assembleia(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'owner']));

        $this->postJson('/api/assemblies', [
            'title' => 'Teste',
            'description' => 'Desc',
            'date' => now()->addWeek()->toDateTimeString(),
        ])->assertStatus(403);
    }

    public function test_criar_assembleia_com_dados_invalidos_devolve_422(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));

        $this->postJson('/api/assemblies', ['title' => '', 'date' => '2020-01-01'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['title', 'description', 'date'])
            ->assertJsonPath('errors.date.0', 'A data da assembleia não pode ser no passado.');
    }

    public function test_aceita_a_data_no_formato_do_input_datetime_local(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));

        // O <input type="datetime-local"> do React envia "2027-02-10T19:00"
        $quando = now()->addMonth(); // um só now(): evita falhar se o minuto mudar a meio do teste
        $data = $quando->format('Y-m-d\TH:i');

        $this->postJson('/api/assemblies', [
            'title' => 'Pintura da escada',
            'description' => "1. Orçamentos.\n2. Votação.",
            'date' => $data,
        ])->assertCreated()->assertJsonPath('data.date', $quando->format('Y-m-d H:i:00'));
    }

    public function test_admin_convoca_assembleia(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));

        $this->postJson('/api/assemblies', [
            'title' => 'Orçamento 2027',
            'description' => 'Aprovação do orçamento.',
            'date' => now()->addWeek()->toDateTimeString(),
        ])->assertCreated()->assertJsonPath('data.status', 'open');
    }

    public function test_proprietario_so_ve_os_seus_apartamentos(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        Apartment::factory()->create(['user_id' => $owner->id]);
        Apartment::factory()->count(2)->create();
        Sanctum::actingAs($owner);

        $this->getJson('/api/apartments')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_proprietario_nao_ve_apartamento_de_outro(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $outro = Apartment::factory()->create(['user_id' => User::factory()->create()->id]);
        Sanctum::actingAs($owner);

        $this->getJson('/api/apartments/'.$outro->id)->assertStatus(403);
    }

    public function test_detalhe_do_apartamento_tem_historico_e_saldo(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $apartment = Apartment::factory()->create(['user_id' => $owner->id]);
        Fee::create(['apartment_id' => $apartment->id, 'year' => 2026, 'month' => 11, 'value' => 50, 'description' => 'Quota', 'amount_paid' => 50, 'status' => 'paid']);
        Fee::create(['apartment_id' => $apartment->id, 'year' => 2026, 'month' => 12, 'value' => 50, 'description' => 'Quota', 'amount_paid' => 20, 'status' => 'pending']);
        Sanctum::actingAs($owner);

        $this->getJson('/api/apartments/'.$apartment->id)
            ->assertOk()
            ->assertJsonCount(2, 'data.fees')
            ->assertJsonPath('data.pending_debt', '30.00')
            ->assertJsonPath('data.total_paid', '70.00');
    }

    public function test_proprietario_nao_paga_quota_de_outro(): void
    {
        $apartment = Apartment::factory()->create(['user_id' => User::factory()->create()->id]);
        $fee = Fee::create(['apartment_id' => $apartment->id, 'year' => 2026, 'month' => 12, 'value' => 50, 'description' => 'Quota', 'amount_paid' => 0, 'status' => 'pending']);
        Sanctum::actingAs(User::factory()->create(['role' => 'owner']));

        $this->postJson('/api/fees/'.$fee->id.'/pay', ['amount_paid' => 50])->assertStatus(403);
    }

    public function test_proprietario_nao_ve_relatorio_de_morosidade(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'owner']));

        $this->getJson('/api/fees/pending')->assertStatus(403);
    }

    // ---------- Encerrar assembleia (cenário de teste do enunciado) ----------

    public function test_encerrar_sem_quorum_falha(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        $apartments = Apartment::factory()->count(4)->create(); // quórum = 3
        $assembly = Assembly::create(['title' => 'T', 'description' => 'D', 'date' => now(), 'status' => 'open']);
        Vote::create(['assembly_id' => $assembly->id, 'apartment_id' => $apartments[0]->id, 'vote' => 'favor']);

        $this->postJson('/api/assemblies/'.$assembly->id.'/close')->assertStatus(400);
        $this->assertSame('open', $assembly->fresh()->status);
    }

    public function test_encerrar_com_quorum_funciona(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        $apartments = Apartment::factory()->count(4)->create(); // quórum = 3
        $assembly = Assembly::create(['title' => 'T', 'description' => 'D', 'date' => now(), 'status' => 'open']);
        foreach ($apartments->take(3) as $apartment) {
            Vote::create(['assembly_id' => $assembly->id, 'apartment_id' => $apartment->id, 'vote' => 'favor']);
        }

        $this->postJson('/api/assemblies/'.$assembly->id.'/close')
            ->assertOk()
            ->assertJsonPath('data.status', 'closed');
    }
}
