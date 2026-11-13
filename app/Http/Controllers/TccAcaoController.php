<?php

namespace App\Http\Controllers;

use App\Enums\AcaoTcc;
use App\Enums\TipoLog;
use App\Models\Tcc;
use App\Models\TccLog;
use App\Models\Usuario;
use App\Services\TccWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Formulário e execução de cada etapa do TCC, e download dos PDFs enviados (download.php do Campus).
 */
class TccAcaoController extends Controller
{
    public function __construct(private TccWorkflow $fluxo) {}

    public function create(Request $request, Tcc $tcc, AcaoTcc $acao): View|RedirectResponse
    {
        Gate::authorize('view', $tcc);
        $usuario = $request->user();

        if (! in_array($acao, $this->fluxo->acoesDisponiveis($tcc, $usuario), true)) {
            return redirect()->route('tccs.show', $tcc)->withErrors(['acao' => 'Ação indisponível na etapa atual.']);
        }

        $banca = $tcc->defesaAtual?->banca;

        return view('tccs.acao', [
            'tcc' => $tcc->load('aluno', 'orientador'),
            'acao' => $acao,
            'emNomeDeOutro' => $this->fluxo->emNomeDeOutro($tcc, $acao, $usuario),
            'avaliadores' => Usuario::professores()->ativos()->whereKeyNot($tcc->id_professor_orientador)->orderBy('nome_completo')->pluck('nome_completo', 'id'),
            'membrosDaBanca' => $banca?->professores()->orderBy('nome_completo')->pluck('nome_completo', 'id') ?? collect(),
        ]);
    }

    public function store(Request $request, Tcc $tcc, AcaoTcc $acao): RedirectResponse
    {
        Gate::authorize('view', $tcc);

        $this->fluxo->executar($tcc, $acao, $request->user(), $request->all());

        return redirect()->route('tccs.show', $tcc)->with('status', 'Movimentação registrada: '.$acao->label().'.');
    }

    /**
     * Baixa o PDF de uma versão, conferindo a integridade (sha256) do arquivo guardado.
     */
    public function baixarVersao(Tcc $tcc, TccLog $versao): StreamedResponse
    {
        Gate::authorize('view', $tcc);
        abort_unless($versao->id_tcc === $tcc->id && $versao->anexo, 404);

        $disco = Storage::disk('local');
        $caminho = $versao->anexo->caminho;
        if (! $disco->exists($caminho) || ! hash_equals($versao->anexo->sha256, hash('sha256', $disco->get($caminho)))) {
            abort(404, 'Arquivo indisponível ou com integridade divergente. Restaure o backup.');
        }

        // Versões são numeradas; orientações e correções levam o id do registro.
        $nome = $versao->tipo === TipoLog::Versao
            ? 'versao-'.$tcc->versoes()->where('id', '<=', $versao->id)->count()
            : Str::slug($versao->tipo->value).'-'.$versao->id;

        return $disco->download($caminho, "TCC-{$tcc->id}-{$nome}.pdf");
    }
}
