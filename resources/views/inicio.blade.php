@php
    $usuario = auth()->user();
    $atalhos = match (true) {
        $usuario->isCoordenacao() => [
            [route('usuarios.create', ['tipo' => 'Aluno']), 'Cadastrar aluno'],
            [route('usuarios.create', ['tipo' => 'Professor']), 'Cadastrar professor'],
            [route('empresas.create'), 'Cadastrar empresa'],
            [route('estagios.create'), 'Novo estágio'],
            [route('documentos.create'), 'Gerar documento'],
            [route('tccs.create'), 'Iniciar proposta de TCC'],
        ],
        $usuario->isAluno() => [
            [route('tccs.create'), 'Iniciar proposta de TCC'],
            [route('documentos.create'), 'Gerar documento de estágio'],
            [route('estagios.index'), 'Meus estágios'],
            [route('modelos.index'), 'Ver modelos de documento'],
        ],
        default => [
            [route('tccs.index'), 'TCCs que oriento e bancas'],
            [route('estagios.index'), 'Estágios que oriento'],
            [route('documentos.index'), 'Documentos para análise'],
        ],
    };
@endphp
<x-layouts.app titulo="Visão geral" pagina="inicio">
<div class="page-heading"><div><div class="eyebrow">SEU PAINEL ACADÊMICO</div><h1>Olá, {{ strtok($usuario->nome_completo, ' ') }}.</h1><p>Acompanhe cada etapa. Deixe a papelada organizada.</p></div>
    @if ($usuario->isCoordenacao())<a class="button" style="display: none;" href="{{ route('estagios.create') }}">+ Novo estágio</a>@endif
</div>
<x-erros />

<div class="stats">
    @foreach ($contagens as [$rotulo, $total, $link])
        <a class="stat panel" href="{{ $link }}"><span>{{ $rotulo }}</span><strong>{{ $total }}</strong><small>{{ $loop->last ? 'TCCs e documentos em aberto' : 'Ver registros →' }}</small></a>
    @endforeach
</div>

<div class="dashboard-grid">
    <div class="stack">
        <section class="panel flush">
            <div class="panel-heading"><div><h2>Aguardando sua ação</h2><p class="muted small">Etapas que cabem a você agora.</p></div><span @class(['badge', 'pending' => $aguardando->isNotEmpty()])>{{ $aguardando->count() }}</span></div>
            @include('partials.tabela-processos', ['linhas' => $aguardando, 'vazio' => 'Nenhum processo aguardando sua ação.'])
        </section>
        <section class="panel flush">
            <div class="panel-heading"><div><h2>Processos em acompanhamento</h2><p class="muted small">Continue de onde parou.</p></div><span class="badge">{{ $contagens[3][1] }}</span></div>
            @include('partials.tabela-processos', ['linhas' => $emAcompanhamento, 'vazio' => 'Nenhum TCC ou documento em aberto.'])
        </section>
    </div>
    <section class="panel">
        <div class="eyebrow">COMECE POR AQUI</div><h2>Acesso rápido</h2>
        <div class="quick-links">
            @foreach ($atalhos as [$link, $rotulo])
                <a href="{{ $link }}">{{ $rotulo }}<span>↗</span></a>
            @endforeach
        </div>
        <p class="muted small">{{ $usuario->isCoordenacao() ? 'Comece pelos participantes. Depois, vincule-os ao estágio ou à proposta de TCC.' : 'As etapas aparecem aqui conforme os processos avançam.' }}</p>
    </section>
</div>
</x-layouts.app>
