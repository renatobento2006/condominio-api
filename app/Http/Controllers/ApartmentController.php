<?php

namespace App\Http\Controllers;

use App\Models\Apartment;
use App\Http\Requests\StoreApartmentRequest;
use App\Http\Resources\ApartmentResource;
use App\Http\Resources\FeeResource;
use Illuminate\Http\Request;

class ApartmentController extends Controller
{
    /**
     * Listar apartamentos
     *
     * Lista os apartamentos com proprietário e dívida pendente.
     * O admin vê todos; o proprietário vê apenas os seus.
     *
     * @group Apartments
     * @authenticated
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $apartments = Apartment::with(['user', 'fees'])
            ->when(! $user->isAdmin(), fn ($query) => $query->where('user_id', $user->id))
            ->orderBy('floor')
            ->orderBy('id') // ordem do prédio: Esq antes de Dto (por texto, "Dto" vinha primeiro)
            ->get();

        return ApartmentResource::collection($apartments);
    }

    /**
     * Detalhe de um apartamento
     *
     * Devolve o apartamento com o histórico de quotas e o saldo calculado.
     * 403 se o proprietário tentar ver um apartamento que não é seu.
     *
     * @group Apartments
     * @authenticated
     */
    public function show(Apartment $apartment)
    {
        $this->authorize('view', $apartment);

        $apartment->load(['user', 'fees' => fn ($query) => $query->orderByDesc('year')->orderByDesc('month')]);

        return response()->json([
            'data' => [
                ...(new ApartmentResource($apartment))->resolve(),
                'total_billed' => number_format($apartment->fees->sum('value'), 2, '.', ''),
                'total_paid' => number_format($apartment->fees->sum('amount_paid'), 2, '.', ''),
                'fees' => FeeResource::collection($apartment->fees),
            ],
        ]);
    }

    /**
     * Criar apartamento (só admin)
     *
     * @group Apartments
     * @authenticated
     *
     * @bodyParam door_number string required Número da porta. Example: 1A
     * @bodyParam floor integer required Piso do apartamento. Example: 1
     */
    public function store(StoreApartmentRequest $request)
    {
        $apartment = Apartment::create($request->validated());

        return response()->json([
            'message' => 'Apartamento registado com sucesso!',
            'data' => new ApartmentResource($apartment),
        ], 201);
    }
}
