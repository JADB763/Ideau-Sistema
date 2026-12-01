<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CadastroController;
use App\Http\Controllers\ContaController;
use App\Http\Controllers\DocumentoAcaoController;
use App\Http\Controllers\DocumentoController;
use App\Http\Controllers\EmpresaController;
use App\Http\Controllers\EstagioController;
use App\Http\Controllers\HistoricoController;
use App\Http\Controllers\InicioController;
use App\Http\Controllers\ModeloController;
use App\Http\Controllers\TccAcaoController;
use App\Http\Controllers\TccController;
use App\Http\Controllers\UsuarioController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);
});

Route::middleware(['auth', 'auth.session', 'ativo'])->group(function () {
    Route::get('/', InicioController::class)->name('inicio');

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

    // TCC: proposta e detalhe; cada etapa do fluxo em /acoes/{acao}. O serviço confere quem pode fazer o quê.
    Route::resource('tccs', TccController::class)->except('destroy');
    Route::get('/tccs/{tcc}/acoes/{acao}', [TccAcaoController::class, 'create'])->name('tccs.acoes.create');
    Route::post('/tccs/{tcc}/acoes/{acao}', [TccAcaoController::class, 'store'])->name('tccs.acoes.store');
    Route::get('/tccs/{tcc}/versoes/{versao}/pdf', [TccAcaoController::class, 'baixarVersao'])->name('tccs.versoes.pdf');

    // Documentos de estágio: requisição com prévia, detalhe e etapas.
    Route::post('/documentos/previa', [DocumentoController::class, 'previa'])->name('documentos.previa');
    Route::resource('documentos', DocumentoController::class)->only(['index', 'create', 'store', 'show'])
        ->parameters(['documentos' => 'documento']);
    Route::get('/documentos/{documento}/acoes/{acao}', [DocumentoAcaoController::class, 'create'])->name('documentos.acoes.create');
    Route::post('/documentos/{documento}/acoes/{acao}', [DocumentoAcaoController::class, 'store'])->name('documentos.acoes.store');

    Route::get('/modelos', ModeloController::class)->name('modelos.index');
    Route::get('/historico', HistoricoController::class)->name('historico');
});
