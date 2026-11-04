<?php

namespace App\Http\Controllers;

use App\Enums\DocumentoStatus;
use App\Enums\TccStatus;
use App\Models\DocumentoEstagio;
use App\Models\Estagio;
use App\Models\Tcc;
use App\Services\DocumentoWorkflow;
use App\Services\TccWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Visão geral (página "inicio" do Campus), com o que espera ação de cada usuário.
 */
class InicioController extends Controller
{
    public function __invoke(Request $request, TccWorkflow $tccs, DocumentoWorkflow $documentos): View
    {
        $usuario = $request->user();

        $tccsAbertos = Tcc::visivelPara($usuario)->where('status', '!=', TccStatus::Concluido)->with('aluno')->orderByDesc('id')->get();
        $documentosAbertos = DocumentoEstagio::visivelPara($usuario)->where('status', '!=', DocumentoStatus::Aprovado)
            ->with('estagio.aluno', 'estagio.empresa')->orderByDesc('atualizado_em')->get();

        $linhas = fn (Collection $tccsLista, Collection $documentosLista) => $tccsLista
            ->map(fn (Tcc $tcc) => ['titulo' => $tcc->titulo, 'detalhe' => $tcc->aluno->nome_completo, 'tipo' => 'TCC', 'status' => $tcc->status->value, 'link' => route('tccs.show', $tcc)])
            ->concat($documentosLista->map(fn (DocumentoEstagio $doc) => ['titulo' => $doc->tipo->value, 'detalhe' => $doc->estagio->titulo, 'tipo' => 'Documento', 'status' => $doc->status->value, 'link' => route('documentos.show', $doc)]));

        return view('inicio', [
            'aguardando' => $linhas(
                $tccsAbertos->filter(fn (Tcc $tcc) => $tccs->aguardaAcaoDe($tcc, $usuario)),
                $documentosAbertos->filter(fn (DocumentoEstagio $doc) => $documentos->aguardaAcaoDe($doc, $usuario)),
            ),
            'emAcompanhamento' => $linhas($tccsAbertos, $documentosAbertos)->take(7),
            'contagens' => [
                ['Estágios', Estagio::visivelPara($usuario)->count(), route('estagios.index')],
                ['Documentos', DocumentoEstagio::visivelPara($usuario)->count(), route('documentos.index')],
                ['TCCs', Tcc::visivelPara($usuario)->count(), route('tccs.index')],
                ['Em acompanhamento', $tccsAbertos->count() + $documentosAbertos->count(), route('historico')],
            ],
        ]);
    }
}
