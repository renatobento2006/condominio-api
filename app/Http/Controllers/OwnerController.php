<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOwnerRequest;
use App\Http\Resources\ApartmentResource;
use App\Http\Resources\UserResource;
use App\Models\Apartment;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class OwnerController extends Controller
{
    /**
     * Registar proprietário
     *
     * Regista um novo proprietário e associa-o a um apartamento.
     *
     * @group Owners
     * @authenticated
     *
     * @bodyParam name string required Nome do proprietário. Example: João Silva
     * @bodyParam email string required Email do proprietário. Example: owner@condominio.pt
     * @bodyParam password string required Password do proprietário. Example: secret123
     * @bodyParam apartment_id integer required ID do apartamento. Example: 1
     */
    public function store(StoreOwnerRequest $request)
    {
        $validatedData = $request->validated();

        $owner = User::create([
            'name' => $validatedData['name'],
            'email' => $validatedData['email'],
            'password' => Hash::make($validatedData['password']),
            'role' => User::ROLE_OWNER,
        ]);

        $apartment = Apartment::findOrFail($validatedData['apartment_id']);
        $apartment->user_id = $owner->id;
        $apartment->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Proprietário registado e associado com sucesso!',
            'owner' => new UserResource($owner),
            'apartment' => new ApartmentResource($apartment->load('user')),
        ], 201);
    }
}
