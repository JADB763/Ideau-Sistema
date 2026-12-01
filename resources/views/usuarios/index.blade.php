<x-layouts.app :titulo="$tipo?->plural() ?? 'Usuários'" pagina="cadastros">
<a class="back-link" href="{{ route('cadastros') }}">← Cadastros</a>
<div class="page-heading">
    <div><div class="eyebrow">CONTAS DE ACESSO</div><h1>{{ $tipo?->plural() ?? 'Usuários' }}</h1><p>Cada conta entra com CPF e senha. Contas não são excluídas: desative para bloquear o acesso.</p></div>
    <a class="button" href="{{ route('usuarios.create', array_filter(['tipo' => $tipo?->name])) }}">+ Nova conta</a>
</div>
<form class="filters" method="get">
    <label class="sr-only" for="q">Buscar</label><input id="q" name="q" placeholder="Nome, CPF, e-mail ou matrícula…" value="{{ $busca }}">
    <label class="sr-only" for="tipo">Tipo</label>
    <select id="tipo" name="tipo">
        <option value="">Todos os tipos</option>
        @foreach (\App\Enums\TipoUsuario::cases() as $opcao)
            <option value="{{ $opcao->name }}" @selected($tipo === $opcao)>{{ $opcao->plural() }}</option>
        @endforeach
    </select>
    <label class="sr-only" for="situacao">Situação</label>
    <select id="situacao" name="situacao">
        <option value="">Ativos e inativos</option>
        <option value="ativos" @selected($situacao === 'ativos')>Só ativos</option>
        <option value="inativos" @selected($situacao === 'inativos')>Só inativos</option>
    </select>
    <button class="secondary">Filtrar</button>
    @if ($busca !== '' || $tipo || $situacao)<a href="{{ route('usuarios.index') }}">Limpar</a>@endif
</form>
<section class="panel flush">
    @if ($usuarios->isEmpty())
        <x-vazio>Nenhuma conta encontrada com estes filtros.</x-vazio>
    @else
        <div class="table-wrap"><table>
            <thead><tr><th>Nome</th><th>Tipo</th><th>CPF</th><th>Matrícula / área</th><th>Situação</th></tr></thead>
            <tbody>
                @foreach ($usuarios as $usuario)
                    <tr>
                        <td><a class="record-title" href="{{ route('usuarios.show', $usuario) }}">{{ $usuario->nome_completo }}</a></td>
                        <td>{{ $usuario->tipo_usuario->value }}</td>
                        <td class="muted">{{ \App\Support\Cpf::formatar($usuario->cpf) }}</td>
                        <td class="muted">{{ $usuario->matricula ?? $usuario->area ?? '—' }}</td>
                        <td><x-badge :texto="$usuario->ativo ? 'Ativo' : 'Inativo'" /></td>
                    </tr>
                @endforeach
            </tbody>
        </table></div>
        {{ $usuarios->links('components.paginacao') }}
    @endif
</section>
</x-layouts.app>
