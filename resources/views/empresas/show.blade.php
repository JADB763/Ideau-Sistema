<x-layouts.app :titulo="$empresa->nome" pagina="cadastros">
<a class="back-link" href="{{ route('empresas.index') }}">← Empresas</a>
<div class="page-heading"><div><div class="eyebrow">EMPRESA</div><h1>{{ $empresa->nome }}</h1><p>CNPJ {{ \App\Support\Cnpj::formatar($empresa->cnpj) }}</p></div></div>
<div class="actions">
    @can('update', $empresa)<a class="button" href="{{ route('empresas.edit', $empresa) }}">Editar empresa</a>@endcan
    @can('create', \App\Models\Estagio::class)<a class="button secondary" href="{{ route('estagios.create', ['empresa' => $empresa->id]) }}">+ Estágio nesta empresa</a>@endcan
</div>
<div class="detail-grid">
    <div class="stack">
        <section class="panel">
            <h2>Informações da empresa</h2>
            <dl class="details">
                <div><dt>E-mail</dt><dd>{{ $empresa->email ?? '—' }}</dd></div>
                <div><dt>Representante</dt><dd>{{ $empresa->representante ?? '—' }}</dd></div>
                <div class="full"><dt>Endereço</dt><dd>{!! nl2br(e($empresa->endereco ?? '—')) !!}</dd></div>
            </dl>
        </section>
        <section class="panel">
            <h2>Estágios</h2>
            <div class="registry-list">
                @forelse ($estagios as $estagio)
                    <a href="{{ route('estagios.show', $estagio) }}"><strong>{{ $estagio->aluno->nome_completo }}</strong><small>{{ $estagio->data_inicio->format('d/m/Y') }} a {{ $estagio->data_termino->format('d/m/Y') }} · {{ $estagio->status->value }}</small></a>
                @empty
                    <p class="muted">Nenhum estágio nesta empresa.</p>
                @endforelse
            </div>
        </section>
    </div>
    <aside class="panel history-panel"><div class="eyebrow">RASTREABILIDADE</div><h2>Histórico do cadastro</h2><x-historico :eventos="$eventos" /></aside>
</div>
</x-layouts.app>
