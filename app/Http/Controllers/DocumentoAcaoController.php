<?php

namespace App\Http\Controllers;

use App\Enums\AcaoDocumento;
use App\Models\DocumentoEstagio;
use App\Services\DocumentoWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Formulário e execução de cada etapa do documento de estágio.
 */
class DocumentoAcaoController extends Controller
{
    public function __construct(private DocumentoWorkflow $fluxo) {}

    public function create(Request $request, DocumentoEstagio $documento, AcaoDocumento $acao): View|RedirectResponse
    {
        Gate::authorize('view', $documento);
        $usuario = $request->user();

        if (! in_array($acao, $this->fluxo->acoesDisponiveis($documento, $usuario), true)) {
            return redirect()->route('documentos.show', $documento)->withErrors(['acao' => 'Ação indisponível na etapa atual.']);
        }

        return view('documentos.acao', [
            'documento' => $documento->load('estagio.aluno', 'estagio.empresa'),
            'acao' => $acao,
            'emNomeDeOutro' => $this->fluxo->emNomeDeOutro($documento, $acao, $usuario),
            'aprovacaoDaEmpresa' => $this->fluxo->registraAprovacaoDaEmpresa($documento, $acao),
        ]);
    }

    public function store(Request $request, DocumentoEstagio $documento, AcaoDocumento $acao): RedirectResponse
    {
        Gate::authorize('view', $documento);

        $this->fluxo->executar($documento, $acao, $request->user(), $request->all());

        return redirect()->route('documentos.show', $documento)->with('status', 'Movimentação registrada: '.$acao->label().'.');
    }
}
