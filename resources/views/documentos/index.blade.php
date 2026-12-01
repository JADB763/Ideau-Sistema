<x-layouts.app titulo="Documentos" pagina="documento">
<div class="page-heading">
    <div><div class="eyebrow">ACOMPANHAMENTO</div><h1>Documentos de estágio</h1><p>Gere versões preenchidas e acompanhe os pareceres.</p></div>
    @can('create', \App\Models\DocumentoEstagio::class)<a class="button" href="{{ route('documentos.create') }}">+ Novo documento</a>@endcan
</div>
<form class="filters" method="get">
    <label class="sr-only" for="q">Buscar</label><input id="q" name="q" placeholder="Aluno ou empresa…" value="{{ $busca }}">
    <label class="sr-only" for="status">Etapa</label>
    <select id="status" name="status">
        <option value="">Todas as etapas</option>
        @foreach (\App\Enums\DocumentoStatus::cases() as $opcao)
            <option value="{{ $opcao->value }}" @selected($status === $opcao)>{{ $opcao->value }}</option>
        @endforeach
    </select>
    <button class="secondary">Filtrar</button>
    @if ($busca !== '' || $status)<a href="{{ route('documentos.index') }}">Limpar</a>@endif
</form>
<section class="panel flush">
    @if ($documentos->isEmpty())
        <x-vazio>Escolha um modelo e um estágio para gerar o primeiro documento.</x-vazio>
    @else
        <div class="table-wrap"><table>
            <thead><tr><th>Documento</th><th>Estágio</th><th>Etapa</th><th>Atualizado</th><th><span class="sr-only">Abrir</span></th></tr></thead>
            <tbody>
                @foreach ($documentos as $documento)
                    <tr>
                        <td><a class="record-title" href="{{ route('documentos.show', $documento) }}">{{ $documento->tipo->value }}</a></td>
                        <td class="muted">{{ $documento->estagio->titulo }}</td>
                        <td><x-badge :texto="$documento->status->value" /></td>
                        <td class="muted">{{ $documento->atualizado_em->format('d/m/Y') }}</td>
                        <td><a href="{{ route('documentos.show', $documento) }}" aria-label="Abrir {{ $documento->tipo->value }}">→</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table></div>
        {{ $documentos->links('components.paginacao') }}
    @endif
</section>
</x-layouts.app>
