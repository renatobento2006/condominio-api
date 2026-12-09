<?php

namespace App\Services;

use App\Models\Assembly;
use App\Models\Apartment;
use App\Models\Vote;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class AssemblyService
{
    public function create(array $data): Assembly
    {
        // Uma assembleia nova começa sempre aberta. Indicamo-lo aqui porque o valor por
        // omissão da BD não é lido de volta para o modelo (a resposta vinha com status null).
        return Assembly::create([...$data, 'status' => 'open']);
    }

    public function registerVote(Assembly $assembly, Apartment $apartment, string $vote)
    {
        // Regras de negócio: lançamos LogicException e o controller converte em HTTP 400.
        // (abort() aqui lançava HttpException, que o controller apanhava como erro 500.)
        if ($assembly->status === 'closed') {
            throw new \LogicException('Esta assembleia já se encontra encerrada.');
        }

        if ($assembly->votes()->where('apartment_id', $apartment->id)->exists()) {
            throw new \LogicException('Este apartamento já votou nesta assembleia.');
        }

        try {
            return DB::transaction(function () use ($assembly, $apartment, $vote) {
                return $assembly->votes()->create([
                    'apartment_id' => $apartment->id,
                    'vote' => $vote,
                ]);
            });
        } catch (UniqueConstraintViolationException $e) {
            // Dois pedidos ao mesmo tempo passaram a verificação acima:
            // o índice unique(assembly_id, apartment_id) da BD trava o segundo.
            throw new \LogicException('Este apartamento já votou nesta assembleia.');
        }
    }

    public function results(Assembly $assembly): array
    {
        $totalApartments = Apartment::count();
        $quorumRequired = $assembly->quorumRequired(); // 50% + 1 dos apartamentos
        $totalVotesCast = $assembly->votes()->count();

        $tallies = $assembly->votes()
            ->selectRaw('vote, count(*) as total')
            ->groupBy('vote')
            ->pluck('total', 'vote')
            ->toArray();

        // Frações e se já votaram (sem dizer o sentido do voto nem o nome do dono):
        // é a lista de presenças da assembleia, usada no React para desenhar a fachada.
        $votedIds = $assembly->votes()->pluck('apartment_id')->all();
        $fractions = Apartment::orderBy('floor')->orderBy('id')->get()
            ->map(fn (Apartment $apartment) => [
                'id' => $apartment->id,
                'door_number' => $apartment->door_number,
                'floor' => $apartment->floor,
                'voted' => in_array($apartment->id, $votedIds),
            ])
            ->values()
            ->all();

        return [
            'assembly_id' => $assembly->id,
            'assembly_title' => $assembly->title,
            'status' => $assembly->status,
            'quorum_validation' => [
                'total_apartments_in_condo' => $totalApartments,
                'quorum_required' => $quorumRequired,
                'total_votes_registered' => $totalVotesCast,
                'quorum_achieved' => $totalVotesCast >= $quorumRequired,
                'note' => $totalVotesCast >= $quorumRequired
                    ? 'Quórum atingido com sucesso.'
                    : 'Falha: Quórum não atingido. A votação não tem validade legal.',
            ],
            'results' => [
                'favor' => $tallies['favor'] ?? 0,
                'contra' => $tallies['contra'] ?? 0,
                'abstencao' => $tallies['abstencao'] ?? 0,
            ],
            'fractions' => $fractions,
        ];
    }

    public function close(Assembly $assembly): Assembly
    {
        // Regras do enunciado: sem quórum, a assembleia não pode ser encerrada
        if ($assembly->status === 'closed') {
            throw new \LogicException('Esta assembleia já se encontra encerrada.');
        }

        if (! $assembly->hasQuorum()) {
            throw new \LogicException(sprintf(
                'Não é possível encerrar: quórum não atingido (%d de %d votos necessários).',
                $assembly->votes()->count(),
                $assembly->quorumRequired()
            ));
        }

        $assembly->update(['status' => 'closed']);

        return $assembly;
    }
}
