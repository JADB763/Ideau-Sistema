<?php

namespace App\Http\Controllers;

use App\Models\DocumentoEstagio;
use App\Models\Estagio;
use App\Models\Evento;
use App\Models\Tcc;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Até 200 movimentações recentes que o usuário pode ver (página "historico" do Campus).
 * A coordenação vê tudo; os demais, os eventos dos TCCs, documentos e estágios visíveis a eles.
 */
class HistoricoController extends Controller
{
    public function __invoke(Request $request): View
    {
        $usuario = $request->user();

        $eventos = Evento::query()
            ->when(! $usuario->isCoordenacao(), fn (Builder $q) => $q->where(fn (Builder $q) => $q
                ->where(fn (Builder $q) => $q->where('entidade_type', 'tcc')->whereIn('entidade_id', Tcc::visivelPara($usuario)->select('id')))
                ->orWhere(fn (Builder $q) => $q->where('entidade_type', 'documento')->whereIn('entidade_id', DocumentoEstagio::visivelPara($usuario)->select('id')))
                ->orWhere(fn (Builder $q) => $q->where('entidade_type', 'estagio')->whereIn('entidade_id', Estagio::visivelPara($usuario)->select('id')))))
            ->with(['usuario', 'entidade' => fn (MorphTo $m) => $m->morphWith([
                DocumentoEstagio::class => ['estagio.aluno', 'estagio.empresa'],
                Estagio::class => ['aluno', 'empresa'],
            ])])
            ->latest('criado_em')
            ->latest('id')
            ->limit(200)
            ->get();

        return view('historico', compact('eventos'));
    }
}
