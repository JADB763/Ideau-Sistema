@php use App\Support\Cpf; @endphp
<x-layouts.app :titulo="$usuario->nome_completo" pagina="cadastros">
<a class="back-link" href="{{ route('usuarios.index', ['tipo' => $usuario->tipo_usuario->name]) }}">← {{ $usuario->tipo_usuario->plural() }}</a>
<div class="page-heading">
    <div><div class="eyebrow">{{ mb_strtoupper($usuario->tipo_usuario->value) }}</div><h1>{{ $usuario->nome_completo }}</h1><p>CPF {{ Cpf::formatar($usuario->cpf) }}</p></div>
    <x-badge :texto="$usuario->ativo ? 'Ativo' : 'Inativo'" />
</div>
<x-erros />
<div class="actions">
    <a class="button" href="{{ route('usuarios.edit', $usuario) }}">Editar cadastro</a>
    @if ($usuario->isAluno() && $usuario->ativo)
        <a class="button secondary" href="{{ route('estagios.create', ['aluno' => $usuario->id]) }}">+ Estágio para este aluno</a>
    @endif
    @unless ($usuario->is(auth()->user()))
        <form method="post" action="{{ route('usuarios.ativo', $usuario) }}">
            @csrf
            @method('patch')
            <button class="secondary">{{ $usuario->ativo ? 'Desativar conta' : 'Reativar conta' }}</button>
        </form>
    @endunless
</div>
<div class="detail-grid">
    <div class="stack">
        <section class="panel">
            <h2>Informações da conta</h2>
            <dl class="details">
                <div><dt>E-mail</dt><dd>{{ $usuario->email }}</dd></div>
                <div><dt>Data de nascimento</dt><dd>{{ $usuario->data_nascimento->format('d/m/Y') }}</dd></div>
                @if ($usuario->isAluno())
                    <div><dt>Matrícula</dt><dd>{{ $usuario->matricula ?? '—' }}</dd></div>
                    <div><dt>Curso</dt><dd>{{ $usuario->curso ?? '—' }}</dd></div>
                    <div class="full"><dt>Instituição</dt><dd>{{ $usuario->instituicao ?? '—' }}</dd></div>
                @elseif ($usuario->isProfessor())
                    <div class="full"><dt>Área de atuação</dt><dd>{{ $usuario->area ?: '—' }}</dd></div>
                @endif
            </dl>
        </section>
        @unless ($usuario->isCoordenacao())
            <section class="panel">
                <h2>{{ $usuario->isAluno() ? 'Estágios' : 'Estágios que orienta' }}</h2>
                <div class="registry-list">
                    @forelse ($estagios as $estagio)
                        <a href="{{ route('estagios.show', $estagio) }}"><strong>{{ $estagio->titulo }}</strong><small>{{ $estagio->data_inicio->format('d/m/Y') }} a {{ $estagio->data_termino->format('d/m/Y') }} · {{ $estagio->status->value }}</small></a>
                    @empty
                        <p class="muted">Nenhum estágio.</p>
                    @endforelse
                </div>
            </section>
        @endunless
    </div>
    <aside class="panel history-panel"><div class="eyebrow">RASTREABILIDADE</div><h2>Histórico do cadastro</h2><x-historico :eventos="$eventos" /></aside>
</div>
</x-layouts.app>
