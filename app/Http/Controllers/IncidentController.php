<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreIncidentRequest;
use App\Http\Requests\UpdateIncidentRequest;
use App\Http\Resources\IncidentResource;
use App\Models\Apartment;
use App\Models\Incident;
use App\Services\IncidentService;
use Illuminate\Http\Request;

class IncidentController extends Controller
{
    public function __construct(private IncidentService $incidentService)
    {
    }

    /**
     * Listar ocorrências
     *
     * Da mais recente para a mais antiga.
     * O admin vê todas; o proprietário vê apenas as dos seus apartamentos.
     *
     * @group Incidents
     * @authenticated
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $incidents = Incident::with('apartment')
            ->when(! $user->isAdmin(), fn ($query) => $query->whereHas(
                'apartment',
                fn ($query) => $query->where('user_id', $user->id)
            ))
            ->orderByDesc('created_at')
            ->orderByDesc('id') // desempate: ocorrências criadas no mesmo segundo
            ->get();

        return IncidentResource::collection($incidents);
    }

    /**
     * Mudar o estado de uma ocorrência (só admin)
     *
     * @group Incidents
     * @authenticated
     *
     * @bodyParam status string required open, in_progress ou resolved. Example: resolved
     */
    public function update(UpdateIncidentRequest $request, Incident $incident)
    {
        $incident->update($request->validated());

        return new IncidentResource($incident->load('apartment'));
    }

    /**
     * Registar ocorrência
     *
     * Cria uma nova ocorrência de condomínio.
     *
     * @group Incidents
     * @authenticated
     *
     * @bodyParam title string required Título da ocorrência. Example: Fuga de água
     * @bodyParam description string required Descrição do problema. Example: Há uma infiltração no prédio.
     */
    public function store(StoreIncidentRequest $request)
    {
        $data = $request->validated();

        // O proprietário só pode registar ocorrências no seu apartamento -> 403
        $apartment = Apartment::findOrFail($data['apartment_id']);
        abort_unless(
            $request->user()->isAdmin() || $apartment->user_id === $request->user()->id,
            403,
            'Só pode registar ocorrências no seu apartamento.'
        );

        $incident = $this->incidentService->create($data);

        return response()->json([
            'status' => 'success',
            'message' => 'Ocorrência registada com sucesso. A administração foi notificada.',
            'incident' => new IncidentResource($incident),
        ], 201);
    }
}
