<x-layouts.app titulo="Modelos de documentos" pagina="modelos">
<div class="page-heading"><div><div class="eyebrow">DOCUMENTOS PRONTOS PARA SOLICITAR</div><h1>Modelos de documentos</h1><p>Escolha o documento e selecione o estágio. Os dados cadastrados serão preenchidos automaticamente.</p></div></div>
<div class="registry-grid">
    @foreach ($modelos as $modelo)
        <section class="panel">
            <span class="badge good">Disponível no sistema</span>
            <h2>{{ $modelo['tipo']->value }}</h2>
            <p class="muted">{{ $modelo['descricao'] }}</p>
            @can('create', \App\Models\DocumentoEstagio::class)
                <a class="button" href="{{ route('documentos.create', ['tipo' => $modelo['tipo']->value]) }}">Solicitar documento →</a>
            @endcan
            <details class="section-end"><summary>Ver texto do modelo</summary><pre class="template-preview">{{ $modelo['fonte'] }}</pre></details>
        </section>
    @endforeach
</div>
<div class="notice">Os modelos são de apoio. Aluno, matrícula, curso, empresa, orientador, supervisor, período e atividades vêm do cadastro. Pareceres, assinaturas e atividades efetivamente realizadas precisam ser informados pelos responsáveis.</div>
</x-layouts.app>
