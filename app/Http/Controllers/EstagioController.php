<?php

namespace App\Http\Controllers;

use App\Enums\EstagioStatus;
use App\Http\Requests\EstagioRequest;
use App\Models\Empresa;
use App\Models\Estagio;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EstagioController extends Controller
{
    /**
     * Lista os estágios visíveis ao usuário (coordenação vê todos).
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Estagio::class);

        $busca = trim((string) $request->query('q'));
        $status = EstagioStatus::tryFrom((string) $request->query('status'));

        $estagios = Estagio::query()
            ->visivelPara($request->user())
            ->with('aluno', 'empresa', 'orientador')
            ->when($status, fn (Builder $q) => $q->where('status', $status))
            ->when($busca !== '', fn (Builder $q) => $q->where(fn (Builder $q) => $q
                ->whereHas('aluno', fn (Builder $a) => $a->where('nome_completo', 'like', "%{$busca}%"))
                ->orWhereHas('empresa', fn (Builder $e) => $e->where('nome', 'like', "%{$busca}%"))))
            ->orderByDesc('data_inicio')
            ->paginate(25)
            ->withQueryString();

        return view('estagios.index', compact('estagios', 'busca', 'status'));
    }

    /**
     * ?empresa= e ?aluno= pré-selecionam os campos (atalhos das páginas da empresa e do aluno).
     */
    public function create(Request $request): View
    {
        Gate::authorize('create', Estagio::class);

        $estagio = new Estagio([
            'id_empresa' => $request->integer('empresa') ?: null,
            'id_aluno' => $request->integer('aluno') ?: null,
        ]);

        return view('estagios.form', ['estagio' => $estagio, ...$this->opcoes()]);
    }

    public function store(EstagioRequest $request): RedirectResponse
    {
        $estagio = Estagio::create([...$request->validated(), 'status' => EstagioStatus::DocumentosIncompletos]);
        $estagio->registrarEvento($request->user(), 'Cadastro criado');

        return redirect()->route('estagios.show', $estagio)->with('status', 'Estágio cadastrado.');
    }

    public function show(Estagio $estagio): View
    {
        Gate::authorize('view', $estagio);

        return view('estagios.show', [
            'estagio' => $estagio->load('aluno', 'empresa', 'orientador'),
            'documentos' => $estagio->documentos()->orderByDesc('id')->get(),
            'eventos' => $estagio->eventos()->with('usuario')->limit(200)->get(),
        ]);
    }

    public function edit(Estagio $estagio): View
    {
        Gate::authorize('update', $estagio);

        return view('estagios.form', ['estagio' => $estagio, ...$this->opcoes($estagio)]);
    }

    public function update(EstagioRequest $request, Estagio $estagio): RedirectResponse
    {
        $estagio->update($request->validated());
        $estagio->registrarEvento($request->user(), 'Cadastro atualizado');

        return redirect()->route('estagios.show', $estagio)->with('status', 'Estágio atualizado.');
    }

    /**
     * Situação do estágio, alterada à mão pela coordenação.
     */
    public function alterarStatus(Request $request, Estagio $estagio): RedirectResponse
    {
        Gate::authorize('update', $estagio);

        $dados = $request->validate([
            'status' => ['required', Rule::enum(EstagioStatus::class), Rule::notIn([$estagio->status->value])],
            'nota' => ['nullable', 'string', 'max:4000'],
        ], ['status.not_in' => 'O estágio já está nesta situação.'], ['status' => 'situação']);

        $anterior = $estagio->status;
        $estagio->update(['status' => $dados['status']]);
        $estagio->registrarEvento($request->user(), "Situação alterada: {$anterior->value} → {$estagio->status->value}", $dados['nota'] ?? null);

        return back()->with('status', 'Situação do estágio atualizada.');
    }

    /**
     * Opções dos selects. Na edição, mantém o aluno/orientador atual mesmo que tenha sido desativado.
     *
     * @return array<string, mixed>
     */
    private function opcoes(?Estagio $estagio = null): array
    {
        $ativosOuAtual = fn (Builder $q, ?int $atual) => $q->where(fn (Builder $q) => $q->where('ativo', true)->when($atual, fn (Builder $q) => $q->orWhere('id', $atual)));

        return [
            'alunos' => Usuario::alunos()->where(fn (Builder $q) => $ativosOuAtual($q, $estagio?->id_aluno))->orderBy('nome_completo')->pluck('nome_completo', 'id'),
            'professores' => Usuario::professores()->where(fn (Builder $q) => $ativosOuAtual($q, $estagio?->id_professor_orientador))->orderBy('nome_completo')->pluck('nome_completo', 'id'),
            'empresas' => Empresa::orderBy('nome')->pluck('nome', 'id'),
        ];
    }
}
