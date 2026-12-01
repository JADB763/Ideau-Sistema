@php
    use App\Enums\FuncaoBanca;
    use App\Enums\TccStatus;
    $banca = $defesa?->banca;
    $ata = $banca?->ata;
    $nota = fn ($valor) => number_format((float) $valor, 2, ',', '.');
    $professores = $banca?->professores->sortBy(fn ($p) => $p->pivot->funcao === FuncaoBanca::Presidente ? 0 : 1) ?? collect();
@endphp
<x-layouts.app :titulo="$tcc->titulo" pagina="tcc">
<a class="back-link" href="{{ route('tccs.index') }}">← TCC e defesa</a>
<div class="page-heading">
    <div><div class="eyebrow">TCC · REVISÃO {{ $tcc->revisao }}</div><h1>{{ $tcc->titulo }}</h1><p>{{ $tcc->aluno->nome_completo }} · orientação de {{ $tcc->orientador->nome_completo }}</p></div>
    <x-badge :texto="$tcc->status->value" />
</div>
<x-erros />
<x-etapas :etapas="TccStatus::cases()" :atual="$tcc->status" rotulo="Etapas do TCC" />
<div class="actions">
    @foreach ($acoes as $acao)
        <a @class(['button', 'secondary' => ! $loop->first]) href="{{ route('tccs.acoes.create', [$tcc, $acao]) }}">{{ $acao->label() }}</a>
    @endforeach
    @can('update', $tcc)<a class="button secondary" href="{{ route('tccs.edit', $tcc) }}">Editar proposta</a>@endcan
</div>
<div class="detail-grid">
    <div class="stack">
        <section class="panel">
            <h2>Informações do TCC</h2>
            <dl class="details">
                <div><dt>Aluno</dt><dd>{{ $tcc->aluno->nome_completo }}</dd></div>
                <div><dt>Matrícula</dt><dd>{{ $tcc->aluno->matricula ?? '—' }}</dd></div>
                <div><dt>Orientador</dt><dd>{{ $tcc->orientador->nome_completo }}</dd></div>
                <div><dt>Resultado</dt><dd>{{ $tcc->status === TccStatus::Concluido ? $tcc->aprovado->value : 'Em andamento' }}</dd></div>
                <div class="full"><dt>Resumo da proposta</dt><dd>{!! nl2br(e($tcc->resumo ?? '—')) !!}</dd></div>
            </dl>
        </section>

        @if ($defesa?->agendado_para)
            <section class="panel">
                <h2>Defesa e banca</h2>
                <p class="big-date">{{ $defesa->agendado_para->format('d/m/Y') }} <span class="muted">às {{ $defesa->agendado_para->format('H:i') }}</span></p>
                <p>{{ $defesa->local }}</p>
                <dl class="details">
                    @foreach ($professores as $professor)
                        <div><dt>{{ $professor->pivot->funcao === FuncaoBanca::Presidente ? 'Orientador (presidente)' : 'Avaliador' }}</dt><dd>{{ $professor->nome_completo }}</dd></div>
                    @endforeach
                </dl>
            </section>
        @endif

        @if ($banca && $veNotas && ($banca->avaliacoes->isNotEmpty() || $ata))
            <section class="panel">
                <h2>Avaliação</h2>
                @if ($ata)
                    <div class="grade-result"><strong>{{ $nota($ata->media_final) }}</strong><div><x-badge :texto="$ata->aprovado ? 'Aprovado' : 'Reprovado'" /><p>Média mínima: {{ $nota($ata->nota_minima) }}</p></div></div>
                @endif
                <dl class="details">
                    @foreach ($professores as $professor)
                        @php $avaliacao = $banca->avaliacoes->firstWhere('id_professor', $professor->id); @endphp
                        <div><dt>{{ $professor->nome_completo }}</dt><dd>{{ $avaliacao ? $nota($avaliacao->nota) : 'Aguardando nota' }}</dd></div>
                    @endforeach
                </dl>
                <p class="muted small">
                    @if (! $ata) Média aritmética das três notas, arredondada a duas casas. As notas podem ser corrigidas até a ata ser registrada.
                    @elseif ($ata->homologada_em) Resultado homologado em {{ $ata->homologada_em->format('d/m/Y') }}.
                    @else Resultado aguardando homologação. @endif
                </p>
            </section>
        @endif

        <section class="panel">
            <h2>Versões do TCC</h2>
            <p class="muted">O cadastro formal (PDF, link ou os dois) acontece durante a orientação, antes da solicitação de defesa.</p>
            @forelse ($tcc->versoes->reverse() as $versao)
                <div class="version-row">
                    <div><strong>Versão {{ $loop->remaining + 1 }} · {{ $versao->titulo }}</strong><small>{{ $versao->data_enviado->format('d/m/Y H:i') }}{{ $tcc->id_versao_liberada === $versao->id ? ' · liberada para defesa' : '' }}{{ $versao->comentario !== '' ? ' · '.$versao->comentario : '' }}</small></div>
                    <span>
                        @if ($versao->link)
                            <a class="button secondary small" href="{{ $versao->link }}" target="_blank" rel="noopener noreferrer">Abrir link ↗</a>
                        @endif
                        @if ($versao->arquivo)
                            <a class="button secondary small" href="{{ route('tccs.versoes.pdf', [$tcc, $versao]) }}">Baixar PDF</a>
                        @endif
                    </span>
                </div>
            @empty
                <div class="mini-empty">Nenhuma versão cadastrada ainda.</div>
            @endforelse
        </section>

        <section class="panel">
            <h2>Orientação e correções</h2>
            <p class="muted small">Reuniões registradas pelo orientador e correções enviadas ao devolver uma versão.</p>
            @forelse ($tcc->acompanhamento->reverse() as $registro)
                <article class="meeting">
                    @if ($registro->tipo === \App\Enums\TipoLog::Correcao)
                        <strong>Correções do orientador · {{ $registro->data_enviado->format('d/m/Y') }}</strong>
                    @else
                        <strong>Orientação · {{ $registro->data_orientacao->format('d/m/Y') }}</strong>
                    @endif
                    <p>{!! nl2br(e($registro->comentario)) !!}</p>
                    <small class="muted">{{ $registro->usuario?->nome_completo }}</small>
                    @if ($registro->link || $registro->arquivo)
                        <div class="section-end">
                            @if ($registro->link)
                                <a class="button secondary small" href="{{ $registro->link }}" target="_blank" rel="noopener noreferrer">Abrir link ↗</a>
                            @endif
                            @if ($registro->arquivo)
                                <a class="button secondary small" href="{{ route('tccs.versoes.pdf', [$tcc, $registro]) }}">Baixar PDF</a>
                            @endif
                        </div>
                    @endif
                </article>
            @empty
                <p class="muted">Nenhuma orientação ou correção registrada.</p>
            @endforelse
        </section>

        @if ($tcc->solicitacoes->isNotEmpty())
            <section class="panel">
                <h2>Solicitações</h2>
                @foreach ($tcc->solicitacoes->sortByDesc('id') as $solicitacao)
                    <div class="version-row">
                        <div><strong>{{ $solicitacao->tipo_de_solicitacao->value }}</strong><small>{{ $solicitacao->data_solicitacao->format('d/m/Y H:i') }}@if ($solicitacao->resposta) · respondida por {{ $solicitacao->resposta->usuario?->nome_completo ?? '—' }}@endif{{ $solicitacao->resposta?->parecer ? ': '.$solicitacao->resposta->parecer : '' }}</small></div>
                        <x-badge :texto="$solicitacao->status->value" />
                    </div>
                @endforeach
            </section>
        @endif
    </div>
    <aside class="panel history-panel"><div class="eyebrow">RASTREABILIDADE</div><h2>Histórico do processo</h2><p class="muted small">Decisões e movimentações registradas. Até 200 eventos recentes.</p><x-historico :eventos="$eventos" /></aside>
</div>
</x-layouts.app>
