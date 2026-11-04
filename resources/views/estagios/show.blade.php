@php
    $podeAlterar = auth()->user()->can('update', $estagio);
    $horas = rtrim(rtrim(number_format((float) $estagio->horas_semanais, 1, ',', ''), '0'), ',');
@endphp
<x-layouts.app :titulo="$estagio->titulo" pagina="estagio">
<a class="back-link" href="{{ route('estagios.index') }}">← Estágios</a>
<div class="page-heading">
    <div><div class="eyebrow">ESTÁGIO</div><h1>{{ $estagio->titulo }}</h1><p>{{ $estagio->data_inicio->format('d/m/Y') }} a {{ $estagio->data_termino->format('d/m/Y') }}</p></div>
    <x-badge :texto="$estagio->status->value" />
</div>
<x-erros />
@if ($podeAlterar)
    <div class="actions"><a class="button" href="{{ route('estagios.edit', $estagio) }}">Editar estágio</a></div>
@endif
<div class="detail-grid">
    <div class="stack">
        <section class="panel">
            <h2>Informações do estágio</h2>
            <dl class="details">
                <div><dt>Aluno</dt><dd>@if ($podeAlterar)<a href="{{ route('usuarios.show', $estagio->aluno) }}">{{ $estagio->aluno->nome_completo }}</a>@else{{ $estagio->aluno->nome_completo }}@endif</dd></div>
                <div><dt>Matrícula</dt><dd>{{ $estagio->aluno->matricula ?? '—' }}</dd></div>
                <div><dt>Empresa</dt><dd>@if ($podeAlterar)<a href="{{ route('empresas.show', $estagio->empresa) }}">{{ $estagio->empresa->nome }}</a>@else{{ $estagio->empresa->nome }}@endif</dd></div>
                <div><dt>Orientador</dt><dd>{{ $estagio->orientador?->nome_completo ?? '—' }}</dd></div>
                <div><dt>Supervisor na empresa</dt><dd>{{ $estagio->supervisor ?? '—' }}</dd></div>
                <div><dt>E-mail do supervisor</dt><dd>{{ $estagio->supervisor_email ?? '—' }}</dd></div>
                <div><dt>Horas semanais</dt><dd>{{ $estagio->horas_semanais !== null ? $horas.' horas' : '—' }}</dd></div>
                <div><dt>Período</dt><dd>{{ $estagio->data_inicio->format('d/m/Y') }} a {{ $estagio->data_termino->format('d/m/Y') }}</dd></div>
                <div class="full"><dt>Atividades previstas</dt><dd>{!! nl2br(e($estagio->atividades ?? '—')) !!}</dd></div>
            </dl>
        </section>
        <section class="panel">
            <h2>Documentos do estágio</h2>
            @forelse ($documentos as $documento)
                <div class="version-row">
                    <div><strong><a href="{{ route('documentos.show', $documento) }}">{{ $documento->tipo->value }}</a></strong><small>Atualizado em {{ $documento->atualizado_em->format('d/m/Y') }}</small></div>
                    <x-badge :texto="$documento->status->value" />
                </div>
            @empty
                <div class="mini-empty">Nenhum documento gerado para este estágio.</div>
            @endforelse
            @can('create', [\App\Models\DocumentoEstagio::class, $estagio])
                <div class="section-end"><a class="button secondary" href="{{ route('documentos.create', ['estagio' => $estagio->id]) }}">Gerar documento deste estágio →</a></div>
            @endcan
        </section>
        @if ($podeAlterar)
            <section class="panel">
                <h2>Situação do estágio</h2>
                <p class="muted small">A situação é alterada à mão pela coordenação e fica registrada no histórico.</p>
                <form method="post" action="{{ route('estagios.status', $estagio) }}" class="form-grid">
                    @csrf
                    @method('patch')
                    <x-campo name="status" label="Nova situação" type="select" :options="collect(\App\Enums\EstagioStatus::cases())->reject(fn ($s) => $s === $estagio->status)->mapWithKeys(fn ($s) => [$s->value => $s->value])" />
                    <x-campo name="nota" label="Observação" type="textarea" :required="false" />
                    <div class="form-actions full"><button type="submit">Alterar situação</button></div>
                </form>
            </section>
        @endif
    </div>
    <aside class="panel history-panel"><div class="eyebrow">RASTREABILIDADE</div><h2>Histórico do estágio</h2><x-historico :eventos="$eventos" /></aside>
</div>
</x-layouts.app>
