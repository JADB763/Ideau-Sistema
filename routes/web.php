<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CadastroController;
use App\Http\Controllers\ContaController;
use App\Http\Controllers\EmpresaController;
use App\Http\Controllers\EstagioController;
use App\Http\Controllers\UsuarioController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);
});

Route::middleware(['auth', 'auth.session', 'ativo'])->group(function () {
    Route::view('/', 'inicio')->name('inicio');

    Route::get('/conta', [ContaController::class, 'edit'])->name('conta');
    Route::put('/conta/senha', [ContaController::class, 'updateSenha'])->name('conta.senha');

    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    // Cadastros: só a coordenação. Registradas antes de estagios/{estagio} por causa de estagios/create.
    Route::middleware('tipo:Coordenacao')->group(function () {
        Route::get('/cadastros', CadastroController::class)->name('cadastros');

        Route::resource('usuarios', UsuarioController::class)->except('destroy');
        Route::patch('/usuarios/{usuario}/ativo', [UsuarioController::class, 'alterarAtivo'])->name('usuarios.ativo');

        Route::resource('empresas', EmpresaController::class)->except('destroy');

        Route::resource('estagios', EstagioController::class)->except(['index', 'show', 'destroy']);
        Route::patch('/estagios/{estagio}/status', [EstagioController::class, 'alterarStatus'])->name('estagios.status');
    });

    // Estágios: cada perfil vê os seus (EstagioPolicy / Estagio::visivelPara).
    Route::resource('estagios', EstagioController::class)->only(['index', 'show']);
});
