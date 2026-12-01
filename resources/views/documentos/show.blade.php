@php
    use App\Enums\DocumentoStatus;
    $estagio = $documento->estagio;
    $ultima = $documento->versoes->last();
    $assunto = $documento->tipo->value.' — '.$estagio->aluno->nome_completo.' — versão '.$ultima->numero;
    $corpo = "Olá,\r\n\r\nEncaminho para análise o documento {$documento->tipo->value} referente ao estágio de {$estagio->aluno->nome_completo}.\r\n\r\n[Anexar o PDF baixado do Campus antes de enviar.]\r\n\r\nAtenciosamente,\r\n".auth()->user()->nome_completo;
    $destinatarios = array_filter(['Orientador' => $ultima->snapshot['orientador']['email'] ?? null, 'Empresa' => $ultima->snapshot['empresa']['email'] ?? null]);
@endphp
<x-layouts.app :titulo="$documento->tipo->value" pagina="documento">
<a class="back-link" href="{{ route('documentos.index') }}">← Documentos</a>
<div class="page-heading">
    <div><div class="eyebrow">DOCUMENTO · REVISÃO {{ $documento->revisao }}</div><h1>{{ $documento->tipo->value }}</h1><p>{{ $estagio->titulo }} · atualizado em {{ $documento->atualizado_em->format('d/m/Y H:i') }}</p></div>
    <x-badge :texto="$documento->status->value" />
</div>
<x-erros />
<x-etapas :etapas="DocumentoStatus::cases()" :atual="$documento->status" rotulo="Etapas do documento" />
<div class="actions">
    @foreach ($acoes as $acao)
        <a @class(['button', 'secondary' => ! $loop->first]) href="{{ route('documentos.acoes.create', [$documento, $acao]) }}">{{ $acao->label() }}</a>
    @endforeach
</div>
<div class="detail-grid">
    <div class="stack">
        <section class="panel">
            <h2>Informações do documento</h2>
            <dl class="details">
                <div><dt>Estágio</dt><dd><a href="{{ route('estagios.show', $estagio) }}">{{ $estagio->titulo }}</a></dd></div>
                <div><dt>Orientador</dt><dd>{{ $estagio->orientador?->nome_completo ?? '—' }}</dd></div>
                <div><dt>Solicitação</dt><dd>{{ $documento->solicitacao?->status->value ?? '—' }}</dd></div>
                <div><dt>Versões</dt><dd>{{ $documento->versoes->count() }}</dd></div>
                <div class="full"><dt>Conteúdo / observações da versão atual</dt><dd>{!! nl2br(e($documento->observacoes ?: '—')) !!}</dd></div>
            </dl>
        </section>
        <section class="panel">
            <h2>Documentos preenchidos</h2>
            <p class="muted">Cada versão preserva os dados do aluno, da empresa e do estágio na data em que foi criada.</p>
            @foreach ($documento->versoes->reverse() as $versao)
                <div class="version-row"><div><strong>Versão {{ $versao->numero }}</strong><small>{{ $versao->criado_em->format('d/m/Y H:i') }} · {{ $versao->status->value }}</small></div></div>
                <details @if ($loop->first) open @endif><summary>Ver texto preenchido</summary><pre class="template-preview">{{ $versao->texto_preenchido }}</pre></details>
            @endforeach
            <div class="notice">Modelos de apoio preenchidos com os cadastros. Ajuste os campos e o texto às exigências da instituição antes de usá-los oficialmente. O download em PDF chega na próxima etapa do sistema.</div>

            @if ($destinatarios)
                <h3>Preparar envio por e-mail</h3>
                <p class="muted small">O Campus abre seu aplicativo de e-mail com destinatário, assunto e texto; não envia mensagens nem registra assinatura digital. Anexe o documento manualmente.</p>
                <div class="actions">
                    @foreach ($destinatarios as $rotulo => $email)
                        <a class="button secondary" href="mailto:{{ rawurlencode($email) }}?subject={{ rawurlencode($assunto) }}&amp;body={{ rawurlencode($corpo) }}">{{ $rotulo }} ↗</a>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
    <aside class="panel history-panel"><div class="eyebrow">RASTREABILIDADE</div><h2>Histórico do documento</h2><p class="muted small">Decisões e movimentações registradas. Até 200 eventos recentes.</p><x-historico :eventos="$eventos" /></aside>
</div>
</x-layouts.app>
