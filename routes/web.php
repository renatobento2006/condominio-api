<?php

use Illuminate\Support\Facades\Route;

// Página inicial: só confirma que a API está a correr (útil para "acordar" o
// serviço no Render antes de uma demonstração). As rotas da API estão em /api.
Route::get('/', function () {
    return response()->json([
        'nome' => 'CondoGest API',
        'estado' => 'online',
        'rotas' => url('/api'),
    ]);
});
