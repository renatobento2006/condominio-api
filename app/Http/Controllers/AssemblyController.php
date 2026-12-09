<?php

namespace App\Http\Controllers;

use App\Models\Assembly;
use App\Models\Apartment;
use App\Http\Requests\StoreAssemblyRequest;
use App\Http\Requests\VoteAssemblyRequest;
use App\Services\AssemblyService;
use App\Http\Resources\AssemblyResource;
use App\Http\Resources\AssemblyResultResource;

class AssemblyController extends Controller
{
    public function __construct(protected AssemblyService $assemblyService)
    {
    }

    /**
     * LISTAR ASSEMBLEIAS
     * GET /api/assemblies
     */
    public function index()
    {
        // Mais recentes primeiro; withCount junta o nº de votos sem carregar os votos todos
        $assemblies = Assembly::withCount('votes')->orderByDesc('date')->get();

        return AssemblyResource::collection($assemblies);
    }

    /**
     * DETALHE DE UMA ASSEMBLEIA
     * GET /api/assemblies/{assembly}
     * Se o id não existir, o route model binding devolve 404 automaticamente.
     */
    public function show(Assembly $assembly)
    {
        $assembly->loadCount('votes');

        return new AssemblyResource($assembly);
    }

    /**
     * CONVOCAR ASSEMBLEIA (só admin — ver routes/api.php)
     * POST /api/assemblies
     * O StoreAssemblyRequest valida os dados: se falharem, o Laravel responde 422
     * com { message, errors: { campo: [...] } } — o formato que o React mostra junto a cada campo.
     */
    public function store(StoreAssemblyRequest $request)
    {
        $assembly = $this->assemblyService->create($request->validated());

        return response()->json([
            'message' => 'Assembleia convocada com sucesso!',
            'data' => new AssemblyResource($assembly->loadCount('votes')),
        ], 201);
    }

    /**
     * REGISTAR VOTO
     * POST /api/assemblies/{assembly}/votes
     */
    public function vote(VoteAssemblyRequest $request, Assembly $assembly)
    {
        // O VoteAssemblyRequest já garante que o apartamento existe (exists:apartments,id)
        $apartment = Apartment::findOrFail($request->apartment_id);

        // Só o dono do apartamento (ou um admin) pode votar com ele -> 403 se não for.
        // Fica FORA do try para o catch (\Exception) não transformar o 403 num 500.
        $this->authorize('vote', [$assembly, $apartment]);

        try {
            $this->assemblyService->registerVote($assembly, $apartment, $request->vote);

            return response()->json([
                'message' => 'Voto registado com sucesso!',
            ], 201);
        } catch (\LogicException $e) {
            // Regras de negócio (assembleia encerrada, apartamento já votou) -> 400
            return response()->json([
                'message' => $e->getMessage(),
            ], 400);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Ocorreu um erro no servidor.',
            ], 500);
        }
    }

    /**
     * RESULTADOS DA VOTAÇÃO COM QUÓRUM
     * GET /api/assemblies/{assembly}/results
     * Quórum = 50% + 1 dos apartamentos do condomínio.
     */
    public function results(Assembly $assembly)
    {
        $this->authorize('viewResults', $assembly);

        return new AssemblyResultResource($this->assemblyService->results($assembly));
    }

    /**
     * ENCERRAR ASSEMBLEIA (só admin)
     * POST /api/assemblies/{assembly}/close
     * Falha (400) se a assembleia já estiver encerrada ou se não houver quórum.
     */
    public function close(Assembly $assembly)
    {
        try {
            $assembly = $this->assemblyService->close($assembly);
        } catch (\LogicException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 400);
        }

        return response()->json([
            'message' => 'Assembleia encerrada com sucesso.',
            'data' => new AssemblyResource($assembly->loadCount('votes')),
        ]);
    }
}
