<?php

namespace App\Http\Controllers;

use App\Enums\DocumentoStatus;
use App\Enums\DocumentoTipo;
use App\Models\DocumentoEstagio;
use App\Models\Estagio;
use App\Services\DocumentoWorkflow;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Lista, requisição com prévia (requisicao.php do Campus) e detalhe dos documentos de estágio.
 */
class DocumentoController extends Controller
{
    public function __construct(private DocumentoWorkflow $fluxo) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', DocumentoEstagio::class);

        $busca = trim((string) $request->query('q'));
        $status = DocumentoStatus::tryFrom((string) $request->query('status'));

        $documentos = DocumentoEstagio::visivelPara($request->user())
            ->with('estagio.aluno', 'estagio.empresa')
            ->when($status, fn (Builder $q) => $q->where('status', $status))
            ->when($busca !== '', fn (Builder $q) => $q->whereHas('estagio', fn (Builder $e) => $e->where(fn (Builder $e) => $e
                ->whereHas('aluno', fn (Builder $a) => $a->where('nome_completo', 'like', "%{$busca}%"))
                ->orWhereHas('empresa', fn (Builder $a) => $a->where('nome', 'like', "%{$busca}%")))))
            ->orderByDesc('atualizado_em')
            ->paginate(25)
            ->withQueryString();

        return view('documentos.index', compact('documentos', 'busca', 'status'));
    }

    /**
     * Requisição de documento. ?tipo= e ?estagio= pré-selecionam o modelo e o estágio.
     */
    public function create(Request $request): View
    {
        Gate::authorize('create', DocumentoEstagio::class);

        return $this->requisicao($request, null);
    }

    /**
     * Mostra a prévia preenchida sem salvar.
     */
    public function previa(Request $request): View
    {
        Gate::authorize('create', DocumentoEstagio::class);

        return $this->requisicao($request, $this->fluxo->previa($request->user(), $request->all()));
    }

    public function store(Request $request): RedirectResponse
    {
        $documento = $this->fluxo->criar($request->user(), $request->all());

        return redirect()->route('documentos.show', $documento)->with('status', 'Requisição criada. O documento foi preenchido com os dados cadastrados.');
    }

    public function show(Request $request, DocumentoEstagio $documento): View
    {
        Gate::authorize('view', $documento);

        $documento->load('estagio.aluno', 'estagio.empresa', 'estagio.orientador', 'versoes', 'solicitacao.resposta.usuario');

        return view('documentos.show', [
            'documento' => $documento,
            'acoes' => $this->fluxo->acoesDisponiveis($documento, $request->user()),
            'eventos' => $documento->eventos()->with('usuario')->limit(200)->get(),
        ]);
    }

    private function requisicao(Request $request, ?array $previa): View
    {
        $usuario = $request->user();

        return view('documentos.create', [
            'previa' => $previa,
            'tipo' => DocumentoTipo::tryFrom((string) $request->input('tipo')),
            'idEstagio' => $request->input('id_estagio', $request->query('estagio')),
            // A prévia renderiza a página direto (sem redirect), então os valores não vêm de old().
            'observacoes' => $request->input('observacoes'),
            'estagios' => Estagio::query()
                ->when(! $usuario->isCoordenacao(), fn (Builder $q) => $q->where('id_aluno', $usuario->id))
                ->with('aluno', 'empresa')
                ->orderByDesc('data_inicio')
                ->get()
                ->mapWithKeys(fn (Estagio $e) => [$e->id => $e->titulo]),
        ]);
    }
}
