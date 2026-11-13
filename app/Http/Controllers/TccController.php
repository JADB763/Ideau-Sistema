<?php

namespace App\Http\Controllers;

use App\Enums\TccStatus;
use App\Models\Tcc;
use App\Models\Usuario;
use App\Services\TccWorkflow;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Lista, proposta e detalhe do TCC. As etapas do fluxo ficam em TccAcaoController.
 */
class TccController extends Controller
{
    public function __construct(private TccWorkflow $fluxo) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Tcc::class);

        $busca = trim((string) $request->query('q'));
        $status = TccStatus::tryFrom((string) $request->query('status'));

        $tccs = Tcc::visivelPara($request->user())
            ->with('aluno', 'orientador')
            ->when($status, fn (Builder $q) => $q->where('status', $status))
            ->when($busca !== '', fn (Builder $q) => $q->where(fn (Builder $q) => $q
                ->where('titulo', 'like', "%{$busca}%")
                ->orWhereHas('aluno', fn (Builder $a) => $a->where('nome_completo', 'like', "%{$busca}%"))))
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('tccs.index', compact('tccs', 'busca', 'status'));
    }

    public function create(): View
    {
        Gate::authorize('create', Tcc::class);

        return view('tccs.form', ['tcc' => new Tcc, ...$this->opcoes()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $tcc = $this->fluxo->criarProposta($request->user(), $request->all());

        return redirect()->route('tccs.show', $tcc)->with('status', 'Proposta criada. O próximo passo é solicitar a orientação.');
    }

    public function show(Request $request, Tcc $tcc): View
    {
        Gate::authorize('view', $tcc);

        $tcc->load('aluno', 'orientador', 'versoes.anexo', 'acompanhamento.usuario', 'acompanhamento.anexo', 'versaoLiberada', 'solicitacoes.resposta.usuario');
        $defesa = $tcc->defesaAtual?->load('banca.professores', 'banca.avaliacoes', 'banca.ata');
        $usuario = $request->user();

        // As notas individuais ficam com a coordenação e a banca até a ata ser registrada.
        $membroDaBanca = $defesa?->banca?->professores->contains('id', $usuario->id) ?? false;

        return view('tccs.show', [
            'tcc' => $tcc,
            'defesa' => $defesa,
            'acoes' => $this->fluxo->acoesDisponiveis($tcc, $usuario),
            'veNotas' => $usuario->isCoordenacao() || $membroDaBanca || $defesa?->banca?->ata,
            'eventos' => $tcc->eventos()->with('usuario')->limit(200)->get(),
        ]);
    }

    public function edit(Tcc $tcc): View
    {
        Gate::authorize('update', $tcc);

        return view('tccs.form', ['tcc' => $tcc, ...$this->opcoes()]);
    }

    public function update(Request $request, Tcc $tcc): RedirectResponse
    {
        $this->fluxo->atualizarProposta($tcc, $request->user(), $request->all());

        return redirect()->route('tccs.show', $tcc)->with('status', 'Proposta atualizada.');
    }

    /**
     * @return array<string, mixed>
     */
    private function opcoes(): array
    {
        return [
            'professores' => Usuario::professores()->ativos()->orderBy('nome_completo')->pluck('nome_completo', 'id'),
            'alunos' => Usuario::alunos()->ativos()->orderBy('nome_completo')->pluck('nome_completo', 'id'),
        ];
    }
}
