@php
    use App\Enums\AcaoDocumento;
    $exigeConfirmacao = $emNomeDeOutro || $aprovacaoDaEmpresa;
    $rotuloNota = match (true) {
        $acao === AcaoDocumento::Devolver => 'Motivo da devolução',
        $aprovacaoDaEmpresa => 'Referência da aprovação da empresa (e-mail, nome do supervisor…)',
        $emNomeDeOutro => 'Referência da decisão recebida (e-mail, ata, ofício…)',
        default => 'Observação',
    };
@endphp
<x-layouts.app :titulo="$acao->label()" pagina="documento">
<a class="back-link" href="{{ route('documentos.show', $documento) }}">← Voltar</a>
<div class="page-heading"><div><div class="eyebrow">DOCUMENTO · {{ mb_strtoupper($documento->status->value) }}</div><h1>{{ $acao->label() }}</h1><p>{{ $documento->tipo->value }} · {{ $documento->estagio->titulo }}</p></div></div>
<x-erros />
@if ($aprovacaoDaEmpresa)
    <div class="notice">A empresa não tem acesso ao sistema. Registre aqui a aprovação recebida dela (por e-mail, assinatura ou contato com o supervisor).</div>
@elseif ($emNomeDeOutro)
    <div class="notice">Você está registrando, em nome do responsável, uma decisão recebida por outro meio. Informe a referência e confirme abaixo; o registro fica no histórico.</div>
@endif
@if ($acao === AcaoDocumento::Revisar)
    <div class="notice">A nova versão usa os dados atuais do estágio e o modelo atual. A versão anterior é preservada e as aprovações recomeçam do rascunho.</div>
@endif
<section class="panel form-panel">
    <form method="post" action="{{ route('documentos.acoes.store', [$documento, $acao]) }}" class="form-grid">
        @csrf
        <input type="hidden" name="revisao" value="{{ $documento->revisao }}">
        @if ($acao === AcaoDocumento::Revisar)
            <x-campo name="observacoes" label="Conteúdo / observações da nova versão" type="textarea" :value="$documento->observacoes" :required="false" />
        @endif
        <x-campo name="nota" :label="$rotuloNota" type="textarea" :required="$emNomeDeOutro || $acao === AcaoDocumento::Devolver" />
        @if ($exigeConfirmacao)
            <x-campo name="confirmado" :label="$aprovacaoDaEmpresa && ! $emNomeDeOutro ? 'Confirmo que a empresa aprovou este documento.' : 'Confirmo que estou registrando uma decisão ou informação efetivamente recebida.'" type="checkbox" />
        @endif
        <div class="form-actions full">
            <button type="submit">Salvar registro →</button>
            <a class="button secondary" href="{{ route('documentos.show', $documento) }}">Cancelar</a>
        </div>
    </form>
</section>
</x-layouts.app>
