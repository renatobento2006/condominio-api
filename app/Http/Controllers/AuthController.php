<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    /**
     * Login
     *
     * Autentica um utilizador e retorna um token de API.
     *
     * @group Authentication
     * @unauthenticated
     *
     * @bodyParam email string required O email do utilizador. Example: admin@condominio.pt
     * @bodyParam password string required A password do utilizador. Example: admin123
     */
    public function login(LoginRequest $request)
    {
        $credentials = $request->validated();

        if (! Auth::attempt($credentials)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Credenciais incorretas',
            ], 401);
        }

        $user = Auth::user();
        $token = $user->createToken('condominio-token')->plainTextToken;

        return response()->json([
            'status' => 'success',
            'message' => 'Login com sucesso',
            'token' => $token,
            'role' => $user->role,
            // O front-end precisa de saber quem entrou (nome e papel) logo após o login
            'user' => new UserResource($user),
        ], 200);
    }

    /**
     * Utilizador autenticado
     *
     * Devolve o dono do token. O front-end usa esta rota ao abrir a aplicação
     * para confirmar se o token guardado ainda é válido (401 se não for).
     *
     * @group Authentication
     * @authenticated
     */
    public function me(Request $request)
    {
        return new UserResource($request->user());
    }

    /**
     * Logout
     *
     * Apaga o token usado neste pedido: deixa de valer de imediato.
     * Responde 204 (sucesso, sem corpo).
     *
     * @group Authentication
     * @authenticated
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }
}
