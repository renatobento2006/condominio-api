<?php

namespace Database\Seeders;

use App\Models\Apartment;
use App\Models\Assembly;
use App\Models\Fee;
use App\Models\Incident;
use App\Models\User;
use App\Models\Vote;
use Illuminate\Database\Seeder;

/**
 * Dados de demonstração de um prédio com 8 frações.
 *
 * Para repor a base de dados (APAGA tudo e cria de novo):
 *   php artisan migrate:fresh --seed
 *
 * Contas (o modelo User faz o hash da password automaticamente):
 *   admin@condominio.pt / admin123      (administrador)
 *   owner@condominio.pt / secret123     (João Silva, proprietário do 1.º Esq)
 *   ...restantes proprietários          / secret123
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'name' => 'Administrador',
            'email' => 'admin@condominio.pt',
            'password' => 'admin123',
            'role' => User::ROLE_ADMIN,
        ]);

        // ---------- Proprietários ----------
        $owners = collect([
            'joao' => ['João Silva', 'owner@condominio.pt'],
            'maria' => ['Maria Santos', 'maria.santos@condominio.pt'],
            'pedro' => ['Pedro Costa', 'pedro.costa@condominio.pt'],
            'ana' => ['Ana Ferreira', 'ana.ferreira@condominio.pt'],
            'rui' => ['Rui Oliveira', 'rui.oliveira@condominio.pt'],
            'carla' => ['Carla Mendes', 'carla.mendes@condominio.pt'],
        ])->map(fn ($dados) => User::create([
            'name' => $dados[0],
            'email' => $dados[1],
            'password' => 'secret123',
            'role' => User::ROLE_OWNER,
        ]));

        // ---------- Apartamentos (o Pedro tem dois; o 4.º Dto está à venda, sem dono) ----------
        $apartments = collect([
            '1.º Esq' => [1, 'joao'],
            '1.º Dto' => [1, 'maria'],
            '2.º Esq' => [2, 'pedro'],
            '2.º Dto' => [2, 'pedro'],
            '3.º Esq' => [3, 'ana'],
            '3.º Dto' => [3, 'rui'],
            '4.º Esq' => [4, 'carla'],
            '4.º Dto' => [4, null],
        ])->map(fn ($dados, $porta) => Apartment::create([
            'door_number' => $porta,
            'floor' => $dados[0],
            'user_id' => $dados[1] ? $owners[$dados[1]]->id : null,
        ]));

        // ---------- Quotas de outubro a dezembro de 2026 (45 € por mês) ----------
        // Valor pago em cada mês: 45 = paga, 0 = por pagar, outro valor = pagamento parcial
        $pagamentos = [
            '1.º Esq' => [10 => 45, 11 => 45, 12 => 45],
            '1.º Dto' => [10 => 45, 11 => 45, 12 => 0],
            '2.º Esq' => [10 => 45, 11 => 45, 12 => 0],
            '2.º Dto' => [10 => 45, 11 => 45, 12 => 0],
            '3.º Esq' => [10 => 45, 11 => 45, 12 => 0],
            '3.º Dto' => [10 => 0, 11 => 0, 12 => 0],
            '4.º Esq' => [10 => 45, 11 => 20, 12 => 0],
            '4.º Dto' => [10 => 0, 11 => 0, 12 => 0],
        ];

        foreach ($pagamentos as $porta => $meses) {
            foreach ($meses as $mes => $pago) {
                Fee::create([
                    'apartment_id' => $apartments[$porta]->id,
                    'year' => 2026,
                    'month' => $mes,
                    'value' => 45,
                    'description' => sprintf('Quota de %02d/2026', $mes),
                    'amount_paid' => $pago,
                    'status' => $pago >= 45 ? 'paid' : 'pending',
                ]);
            }
        }

        // ---------- Assembleias e votos ----------
        // Com 8 frações, o quórum é 5 votos (50% + 1)
        $assembleias = [
            [
                'title' => 'Assembleia ordinária: aprovação das contas de 2025',
                'description' => "1. Aprovação do relatório e contas de 2025.\n2. Eleição da administração.\n3. Outros assuntos.",
                'date' => '2026-03-14 18:00:00',
                'status' => 'closed',
                'votos' => ['1.º Esq' => 'favor', '1.º Dto' => 'favor', '2.º Esq' => 'favor', '2.º Dto' => 'favor', '3.º Esq' => 'contra', '4.º Esq' => 'abstencao'],
            ],
            [
                'title' => 'Obras de impermeabilização da cobertura',
                'description' => "1. Apresentação de três orçamentos.\n2. Escolha da empresa.\n3. Quota extraordinária para as obras.",
                'date' => '2026-06-20 18:30:00',
                'status' => 'closed',
                'votos' => ['1.º Esq' => 'favor', '2.º Esq' => 'contra', '2.º Dto' => 'contra', '3.º Esq' => 'favor', '3.º Dto' => 'favor'],
            ],
            [
                'title' => 'Orçamento do condomínio para 2027',
                'description' => "1. Proposta de orçamento para 2027.\n2. Atualização do valor da quota mensal.\n3. Fundo comum de reserva.",
                'date' => '2026-12-18 19:00:00',
                'status' => 'open',
                'votos' => ['1.º Dto' => 'favor', '3.º Esq' => 'favor', '4.º Esq' => 'contra'],
            ],
            [
                'title' => 'Instalação de painéis solares',
                'description' => "1. Estudo de viabilidade.\n2. Candidatura a apoios do Fundo Ambiental.\n3. Votação da instalação.",
                'date' => '2027-01-15 19:00:00',
                'status' => 'open',
                'votos' => [],
            ],
        ];

        foreach ($assembleias as $dados) {
            $assembly = Assembly::create([
                'title' => $dados['title'],
                'description' => $dados['description'],
                'date' => $dados['date'],
                'status' => $dados['status'],
            ]);

            foreach ($dados['votos'] as $porta => $voto) {
                Vote::create([
                    'assembly_id' => $assembly->id,
                    'apartment_id' => $apartments[$porta]->id,
                    'vote' => $voto,
                ]);
            }
        }

        // ---------- Ocorrências ----------
        Incident::create([
            'apartment_id' => $apartments['1.º Esq']->id,
            'title' => 'Lâmpada fundida no hall de entrada',
            'description' => 'A lâmpada junto às caixas do correio não acende desde segunda-feira.',
            'status' => 'resolved',
        ]);
        Incident::create([
            'apartment_id' => $apartments['3.º Dto']->id,
            'title' => 'Infiltração no teto da garagem',
            'description' => 'Há uma mancha de humidade por cima do lugar 6 que aumenta quando chove.',
            'status' => 'in_progress',
        ]);
        Incident::create([
            'apartment_id' => $apartments['2.º Esq']->id,
            'title' => 'Porta da entrada não fecha',
            'description' => 'A porta principal fica entreaberta: a mola parece estar partida.',
            'status' => 'open',
        ]);
    }
}
