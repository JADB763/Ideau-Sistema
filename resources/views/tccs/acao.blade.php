@php
    use App\Enums\AcaoTcc;
    $notaObrigatoria = $emNomeDeOutro || in_array($acao, [AcaoTcc::Recusar, AcaoTcc::Reuniao], true);
    // Ao devolver uma versão, o orientador pode anexar as correções; numa orientação, um material de apoio.
    $devolveVersao = $acao === AcaoTcc::Recusar && $tcc->status === \App\Enums\TccStatus::VersaoEmAnalise;
    $anexoOpcional = $devolveVersao || $acao === AcaoTcc::Reuniao;
    $rotuloNota = match ($acao) {
        AcaoTcc::Recusar => $devolveVersao ? 'Motivo da devolução e correções pedidas' : 'Motivo da devolução',
        AcaoTcc::Reuniao => 'Registro da orientação',
        default => $emNomeDeOutro ? 'Referência da decisão recebida (e-mail, ata, ofício…)' : 'Observação',
    };
@endphp
<x-layouts.app :titulo="$acao->label()" pagina="tcc">
<a class="back-link" href="{{ route('tccs.show', $tcc) }}">← Voltar</a>
<div class="page-heading"><div><div class="eyebrow">TCC · {{ mb_strtoupper($tcc->status->value) }}</div><h1>{{ $acao->label() }}</h1><p>{{ $tcc->titulo }} · {{ $tcc->aluno->nome_completo }}</p></div></div>
<x-erros />
@if ($emNomeDeOutro)
    <div class="notice">Você está registrando, em nome do responsável, uma decisão recebida por outro meio. Informe a referência e confirme abaixo; o registro fica no histórico do processo.</div>
@endif
<section class="panel form-panel">
    <form method="post" action="{{ route('tccs.acoes.store', [$tcc, $acao]) }}" class="form-grid" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="revisao" value="{{ $tcc->revisao }}">

        @switch ($acao)
            @case (AcaoTcc::Reuniao)
                <x-campo name="data" label="Data da orientação" type="date" :max="now()->format('Y-m-d')" />
                @break
            @case (AcaoTcc::Versao)
                <x-campo name="titulo" label="Título do TCC" :value="$tcc->titulo" maxlength="200" full />
                <x-campo name="pdf" label="Arquivo PDF do TCC (até 10 MB)" type="file" :required="false" />
                <x-campo name="link" label="Link do TCC (Google Docs, Drive…)" type="url" :required="false" maxlength="2000" placeholder="https://docs.google.com/…" full />
                <p class="full muted small">Envie o PDF, informe um link ou os dois. Se usar link, deixe o documento compartilhado com o orientador e a banca. Diferente do PDF, o conteúdo de um link pode mudar depois do envio.</p>
                @break
            @case (AcaoTcc::Agendar)
                <x-campo name="data" label="Data da defesa" type="date" />
                <x-campo name="hora" label="Horário" type="time" />
                <x-campo name="local" label="Local / link da defesa" maxlength="1000" full />
                <x-campo name="avaliador1" label="Avaliador 1" type="select" :options="$avaliadores" />
                <x-campo name="avaliador2" label="Avaliador 2" type="select" :options="$avaliadores" />
                <p class="full muted small">O orientador ({{ $tcc->orientador->nome_completo }}) preside a banca. Escolha dois avaliadores diferentes dele.</p>
                @break
            @case (AcaoTcc::Avaliar)
                @if (auth()->user()->isCoordenacao())
                    <x-campo name="id_professor" label="Professor da banca" type="select" :options="$membrosDaBanca" />
                @endif
                <x-campo name="nota_banca" label="Nota (0 a 10)" type="number" min="0" max="10" step="0.01" />
                @break
            @case (AcaoTcc::RegistrarAta)
                <x-campo name="nota_minima" label="Média mínima definida pela instituição" type="number" min="0" max="10" step="0.01" />
                <p class="full muted">A média é aritmética: (orientador + avaliador 1 + avaliador 2) ÷ 3, arredondada para duas casas decimais. Depois da ata, as notas não podem mais ser alteradas.</p>
                @break
        @endswitch

        <x-campo name="nota" :label="$rotuloNota" type="textarea" :required="$notaObrigatoria" />
        @if ($anexoOpcional)
            <x-campo name="pdf" :label="$devolveVersao ? 'PDF com as correções (até 10 MB)' : 'Arquivo PDF (até 10 MB)'" type="file" :required="false" />
            <x-campo name="link" :label="$devolveVersao ? 'Link com as correções (Google Docs, Drive…)' : 'Link (Google Docs, Drive…)'" type="url" :required="false" maxlength="2000" placeholder="https://docs.google.com/…" full />
            <p class="full muted small">Anexo opcional: um PDF, um link ou os dois. O aluno vê em “Orientação e correções”, na página do TCC.</p>
        @endif
        @if ($emNomeDeOutro)
            <x-campo name="confirmado" label="Confirmo que estou registrando uma decisão ou informação efetivamente recebida." type="checkbox" />
        @endif

        <div class="form-actions full">
            <button type="submit">Salvar registro →</button>
            <a class="button secondary" href="{{ route('tccs.show', $tcc) }}">Cancelar</a>
        </div>
    </form>
</section>
</x-layouts.app>
