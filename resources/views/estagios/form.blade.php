@php
    $editando = $estagio->exists;
    $titulo = $editando ? 'Editar estágio' : 'Novo estágio';
    $faltando = array_keys(array_filter(['alunos ativos' => $alunos->isEmpty(), 'professores ativos' => $professores->isEmpty(), 'empresas' => $empresas->isEmpty()]));
@endphp
<x-layouts.app :titulo="$titulo" pagina="estagio">
<a class="back-link" href="{{ $editando ? route('estagios.show', $estagio) : route('estagios.index') }}">← Voltar</a>
<div class="page-heading"><div><div class="eyebrow">ESTÁGIO</div><h1>{{ $titulo }}</h1><p>{{ $editando ? $estagio->titulo : 'Vincule aluno, empresa e orientador. Esses dados preenchem os documentos.' }}</p></div></div>
@if ($faltando)
    <div class="notice">Antes de continuar, cadastre {{ implode(', ', $faltando) }} em <a href="{{ route('cadastros') }}">Cadastros</a>.</div>
@endif
<x-erros />
<section class="panel form-panel">
    <form method="post" action="{{ $editando ? route('estagios.update', $estagio) : route('estagios.store') }}" class="form-grid">
        @csrf
        @if ($editando) @method('put') @endif
        <x-campo name="id_aluno" label="Aluno" type="select" :options="$alunos" :value="$estagio->id_aluno" />
        <x-campo name="id_empresa" label="Empresa" type="select" :options="$empresas" :value="$estagio->id_empresa" />
        <x-campo name="id_professor_orientador" label="Orientador" type="select" :options="$professores" :value="$estagio->id_professor_orientador" />
        <x-campo name="horas_semanais" label="Horas semanais" type="number" :value="$estagio->horas_semanais" min="1" max="60" step="0.5" />
        <x-campo name="supervisor" label="Supervisor na empresa" :value="$estagio->supervisor" />
        <x-campo name="supervisor_email" label="E-mail do supervisor" type="email" :value="$estagio->supervisor_email" maxlength="254" />
        <x-campo name="data_inicio" label="Início" type="date" :value="$estagio->data_inicio" />
        <x-campo name="data_termino" label="Término" type="date" :value="$estagio->data_termino" />
        <x-campo name="atividades" label="Atividades previstas" type="textarea" :value="$estagio->atividades" />
        @unless ($editando)
            <p class="full muted small">O estágio começa como “{{ \App\Enums\EstagioStatus::DocumentosIncompletos->value }}”. A situação é alterada na página do estágio.</p>
        @endunless
        <div class="form-actions full">
            <button type="submit">Salvar estágio →</button>
            <a class="button secondary" href="{{ $editando ? route('estagios.show', $estagio) : route('estagios.index') }}">Cancelar</a>
        </div>
    </form>
</section>
</x-layouts.app>
