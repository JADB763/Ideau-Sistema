<x-layouts.app titulo="Cadastros" pagina="cadastros">
<div class="page-heading"><div><div class="eyebrow">BASE DO SEU CAMPUS</div><h1>Cadastros</h1><p>Contas, empresas e as informações que preenchem os processos e documentos.</p></div></div>
<div class="registry-grid">
    @foreach ($grupos as $grupo)
        <section class="panel">
            <div class="panel-heading"><h2>{{ $grupo['tipo']->plural() }}</h2><span class="badge">{{ $grupo['total'] }}</span></div>
            <a class="button secondary" href="{{ route('usuarios.create', ['tipo' => $grupo['tipo']->name]) }}">+ {{ $grupo['tipo'] === \App\Enums\TipoUsuario::Coordenacao ? 'Conta da coordenação' : $grupo['tipo']->value }}</a>
            <div class="registry-list">
                @forelse ($grupo['recentes'] as $usuario)
                    <a href="{{ route('usuarios.show', $usuario) }}"><strong>{{ $usuario->nome_completo }}</strong><small>{{ $usuario->matricula ? $usuario->matricula.' · ' : '' }}{{ $usuario->email }}{{ $usuario->ativo ? '' : ' · inativo' }}</small></a>
                @empty
                    <p class="muted">Nenhum cadastro ainda.</p>
                @endforelse
            </div>
            @if ($grupo['total'] > $grupo['recentes']->count())
                <a href="{{ route('usuarios.index', ['tipo' => $grupo['tipo']->name]) }}">Ver todos ({{ $grupo['total'] }}) →</a>
            @endif
        </section>
    @endforeach
    <section class="panel">
        <div class="panel-heading"><h2>Empresas</h2><span class="badge">{{ $totalEmpresas }}</span></div>
        <a class="button secondary" href="{{ route('empresas.create') }}">+ Empresa</a>
        <div class="registry-list">
            @forelse ($empresas as $empresa)
                <a href="{{ route('empresas.show', $empresa) }}"><strong>{{ $empresa->nome }}</strong><small>{{ \App\Support\Cnpj::formatar($empresa->cnpj) }} · {{ $empresa->email }}</small></a>
            @empty
                <p class="muted">Nenhum cadastro ainda.</p>
            @endforelse
        </div>
        @if ($totalEmpresas > $empresas->count())
            <a href="{{ route('empresas.index') }}">Ver todas ({{ $totalEmpresas }}) →</a>
        @endif
    </section>
</div>
<p class="muted small">Comece pelos participantes. Depois, vincule-os em <a href="{{ route('estagios.index') }}">Estágios</a>.</p>
</x-layouts.app>
