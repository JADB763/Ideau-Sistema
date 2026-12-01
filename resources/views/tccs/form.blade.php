@php
    $editando = $tcc->exists;
    $titulo = $editando ? 'Editar proposta' : 'Nova proposta de TCC';
@endphp
<x-layouts.app :titulo="$titulo" pagina="tcc">
<a class="back-link" href="{{ $editando ? route('tccs.show', $tcc) : route('tccs.index') }}">← Voltar</a>
<div class="page-heading"><div><div class="eyebrow">TCC</div><h1>{{ $titulo }}</h1><p>{{ $editando ? $tcc->titulo : 'Tema, resumo e o orientador pretendido. O cadastro formal (PDF ou link) vem depois, durante a orientação.' }}</p></div></div>
<x-erros />
<section class="panel form-panel">
    <form method="post" action="{{ $editando ? route('tccs.update', $tcc) : route('tccs.store') }}" class="form-grid">
        @csrf
        @if ($editando)
            @method('put')
            <input type="hidden" name="revisao" value="{{ old('revisao', $tcc->revisao) }}">
        @endif
        @if (! $editando && auth()->user()->isCoordenacao())
            <x-campo name="id_aluno" label="Aluno" type="select" :options="$alunos" />
        @endif
        <x-campo name="id_professor_orientador" label="Orientador pretendido" type="select" :options="$professores" :value="$tcc->id_professor_orientador" />
        <x-campo name="titulo" label="Tema da proposta" :value="$tcc->titulo" maxlength="200" full />
        <x-campo name="resumo" label="Resumo da proposta" type="textarea" :value="$tcc->resumo" />
        <div class="form-actions full">
            <button type="submit">Salvar proposta →</button>
            <a class="button secondary" href="{{ $editando ? route('tccs.show', $tcc) : route('tccs.index') }}">Cancelar</a>
        </div>
    </form>
</section>
</x-layouts.app>
