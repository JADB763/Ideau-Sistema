@php
    $editando = $empresa->exists;
    $titulo = $editando ? 'Editar empresa' : 'Nova empresa';
@endphp
<x-layouts.app :titulo="$titulo" pagina="cadastros">
<a class="back-link" href="{{ $editando ? route('empresas.show', $empresa) : route('cadastros') }}">← Voltar</a>
<div class="page-heading"><div><div class="eyebrow">EMPRESA</div><h1>{{ $titulo }}</h1><p>{{ $editando ? $empresa->nome : 'Todos os campos aparecem nos documentos de estágio.' }}</p></div></div>
<x-erros />
<section class="panel form-panel">
    <form method="post" action="{{ $editando ? route('empresas.update', $empresa) : route('empresas.store') }}" class="form-grid">
        @csrf
        @if ($editando) @method('put') @endif
        <x-campo name="nome" label="Razão social" :value="$empresa->nome" maxlength="250" full />
        <x-campo name="cnpj" label="CNPJ" :value="$empresa->cnpj ? \App\Support\Cnpj::formatar($empresa->cnpj) : null" inputmode="numeric" maxlength="18" placeholder="00.000.000/0000-00" />
        <x-campo name="email" label="E-mail" type="email" :value="$empresa->email" maxlength="254" />
        <x-campo name="representante" label="Representante" :value="$empresa->representante" full />
        <x-campo name="endereco" label="Endereço" type="textarea" :value="$empresa->endereco" />
        <div class="form-actions full">
            <button type="submit">Salvar empresa →</button>
            <a class="button secondary" href="{{ $editando ? route('empresas.show', $empresa) : route('cadastros') }}">Cancelar</a>
        </div>
    </form>
</section>
</x-layouts.app>
