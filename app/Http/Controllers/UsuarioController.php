<?php

namespace App\Http\Controllers;

use App\Enums\TipoUsuario;
use App\Http\Requests\UsuarioRequest;
use App\Models\Usuario;
use App\Support\Cpf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Contas de alunos, professores e coordenação, mantidas pela coordenação.
 */
class UsuarioController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Usuario::class);

        $tipo = $this->tipoDaQuery($request);
        $busca = trim((string) $request->query('q'));
        $situacao = $request->query('situacao');

        $usuarios = Usuario::query()
            ->when($tipo, fn (Builder $q) => $q->where('tipo_usuario', $tipo))
            ->when($situacao === 'ativos', fn (Builder $q) => $q->where('ativo', true))
            ->when($situacao === 'inativos', fn (Builder $q) => $q->where('ativo', false))
            ->when($busca !== '', fn (Builder $q) => $q->where(fn (Builder $q) => $q
                ->where('nome_completo', 'like', "%{$busca}%")
                ->orWhere('email', 'like', "%{$busca}%")
                ->orWhere('matricula', 'like', "%{$busca}%")
                ->when(Cpf::normalizar($busca) !== '', fn (Builder $q) => $q->orWhere('cpf', 'like', '%'.Cpf::normalizar($busca).'%'))))
            ->orderBy('nome_completo')
            ->paginate(25)
            ->withQueryString();

        return view('usuarios.index', compact('usuarios', 'tipo', 'busca', 'situacao'));
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Usuario::class);

        return view('usuarios.form', ['usuario' => new Usuario, 'tipo' => $this->tipoDaQuery($request)]);
    }

    public function store(UsuarioRequest $request): RedirectResponse
    {
        $usuario = Usuario::create($request->dados());
        $usuario->registrarEvento($request->user(), 'Cadastro criado');

        return redirect()->route('usuarios.show', $usuario)->with('status', 'Conta criada. Informe ao usuário o CPF e a senha inicial.');
    }

    public function show(Usuario $usuario): View
    {
        Gate::authorize('view', $usuario);

        $estagios = match ($usuario->tipo_usuario) {
            TipoUsuario::Aluno => $usuario->estagios(),
            TipoUsuario::Professor => $usuario->estagiosOrientados(),
            TipoUsuario::Coordenacao => null,
        };

        return view('usuarios.show', [
            'usuario' => $usuario,
            'estagios' => $estagios?->with('aluno', 'empresa')->orderByDesc('data_inicio')->get() ?? collect(),
            'eventos' => $usuario->eventos()->with('usuario')->limit(200)->get(),
        ]);
    }

    public function edit(Usuario $usuario): View
    {
        Gate::authorize('update', $usuario);

        return view('usuarios.form', ['usuario' => $usuario, 'tipo' => $usuario->tipo_usuario]);
    }

    public function update(UsuarioRequest $request, Usuario $usuario): RedirectResponse
    {
        $dados = $request->dados();
        $usuario->update($dados);

        $usuario->registrarEvento($request->user(), 'Cadastro atualizado');
        if (isset($dados['senha'])) {
            $usuario->registrarEvento($request->user(), 'Senha redefinida pela coordenação');
        }

        return redirect()->route('usuarios.show', $usuario)->with('status', 'Cadastro atualizado.');
    }

    /**
     * Desativa ou reativa a conta. Contas não são excluídas, para preservar o histórico.
     */
    public function alterarAtivo(Request $request, Usuario $usuario): RedirectResponse
    {
        Gate::authorize('update', $usuario);

        if ($usuario->is($request->user())) {
            return back()->withErrors(['ativo' => 'Você não pode desativar a própria conta.']);
        }

        $usuario->update(['ativo' => ! $usuario->ativo]);
        $usuario->registrarEvento($request->user(), $usuario->ativo ? 'Conta reativada' : 'Conta desativada');

        return back()->with('status', $usuario->ativo ? 'Conta reativada.' : 'Conta desativada. O usuário não consegue mais entrar.');
    }

    /**
     * ?tipo=Aluno|Professor|Coordenacao (nomes dos cases de TipoUsuario).
     */
    private function tipoDaQuery(Request $request): ?TipoUsuario
    {
        return collect(TipoUsuario::cases())->first(fn (TipoUsuario $t) => $t->name === $request->query('tipo'));
    }
}
