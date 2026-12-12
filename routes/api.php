<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ApartmentController;
use App\Http\Controllers\OwnerController;
use App\Http\Controllers\FeeController;
use App\Http\Controllers\AssemblyController;
use App\Http\Controllers\IncidentController;
use App\Http\Controllers\AuthController;

// Rota Pública (Não precisa de token)
Route::post('/login', [AuthController::class, 'login'])->name('login');

// Rotas Protegidas (Precisam do Token Sanctum) -> 401 sem token válido
Route::middleware('auth:sanctum')->group(function () {

    // Sessão
    Route::get('/user', [AuthController::class, 'me'])->name('user');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Apartamentos (o admin vê todos; o proprietário só os seus)
    Route::get('/apartments', [ApartmentController::class, 'index'])->name('apartments.index');
    Route::get('/apartments/{apartment}', [ApartmentController::class, 'show'])->name('apartments.show');

    // Quotas (a Policy garante que só o dono do apartamento ou o admin paga)
    Route::post('/fees/{fee}/pay', [FeeController::class, 'pay'])->name('fees.pay');

    // Assembleias
    Route::get('/assemblies', [AssemblyController::class, 'index'])->name('assemblies.index');
    Route::get('/assemblies/{assembly}', [AssemblyController::class, 'show'])->name('assemblies.show');
    Route::post('/assemblies/{assembly}/votes', [AssemblyController::class, 'vote'])->name('assemblies.vote');
    Route::get('/assemblies/{assembly}/results', [AssemblyController::class, 'results'])->name('assemblies.results');

    // Ocorrências (o proprietário só vê e só regista as dos seus apartamentos)
    Route::get('/incidents', [IncidentController::class, 'index'])->name('incidents.index');
    Route::post('/incidents', [IncidentController::class, 'store'])->name('incidents.store');

    // Só administradores -> 403 para proprietários (middleware EnsureUserHasRole)
    Route::middleware('role:admin')->group(function () {
        Route::post('/apartments', [ApartmentController::class, 'store'])->name('apartments.store');
        Route::post('/owners', [OwnerController::class, 'store'])->name('owners.store');
        Route::post('/fees', [FeeController::class, 'store'])->name('fees.store');
        Route::get('/fees/pending', [FeeController::class, 'pending'])->name('fees.pending');
        Route::post('/assemblies', [AssemblyController::class, 'store'])->name('assemblies.store');
        Route::post('/assemblies/{assembly}/close', [AssemblyController::class, 'close'])->name('assemblies.close');
        Route::patch('/incidents/{incident}', [IncidentController::class, 'update'])->name('incidents.update');
    });
});
