<x-layouts.app titulo="Solicitar documento" pagina="modelos">
<a class="back-link" href="{{ route('modelos.index') }}">← Modelos disponíveis</a>
<div class="page-heading"><div><div class="eyebrow">PREENCHIMENTO AUTOMÁTICO</div><h1>Solicitar documento</h1><p>Os dados do aluno e dos responsáveis são obtidos a partir do estágio selecionado.</p></div></div>
<x-erros />
@if ($estagios->isEmpty())
    <div class="notice">{{ auth()->user()->isCoordenacao() ? 'Cadastre um estágio antes de gerar documentos.' : 'Você ainda não tem estágio cadastrado. Procure a coordenação.' }}</div>
@endif
<section class="panel form-panel">
    <form method="post" action="{{ route('documentos.store') }}" class="form-grid">
        @csrf
        <x-campo name="tipo" label="Modelo" type="select" :options="collect(\App\Enums\DocumentoTipo::cases())->mapWithKeys(fn ($t) => [$t->value => $t->value])" :value="$tipo" />
        <x-campo name="id_estagio" label="Estágio" type="select" :options="$estagios" :value="$idEstagio" />
        <x-campo name="observacoes" label="Informações complementares" type="textarea" :value="$observacoes" :required="false" />
        <div class="form-actions full">
            <button formaction="{{ route('documentos.previa') }}">Visualizar preenchimento</button>
            <button class="secondary">Criar requisição e documento</button>
        </div>
    </form>
</section>
@if ($previa)
    <section class="panel form-panel section-end">
        <h2>Prévia preenchida</h2>
        <p class="muted small">Confira os dados. Ao criar a requisição, este conteúdo é salvo como a versão 1 do documento.</p>
        <pre class="template-preview">{{ $previa['texto_preenchido'] }}</pre>
    </section>
@endif
</x-layouts.app>
