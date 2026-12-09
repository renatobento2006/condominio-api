<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreIncidentRequest;
use App\Models\Apartment;
use App\Http\Resources\IncidentResource;
use App\Services\IncidentService;

class IncidentController extends Controller
{
    public function __construct(private IncidentService $incidentService)
    {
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
