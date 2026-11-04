<x-layouts.app titulo="Empresas" pagina="cadastros">
<a class="back-link" href="{{ route('cadastros') }}">← Cadastros</a>
<div class="page-heading">
    <div><div class="eyebrow">CONCEDENTES DE ESTÁGIO</div><h1>Empresas</h1><p>Os dados da empresa preenchem os documentos de estágio.</p></div>
    <a class="button" href="{{ route('empresas.create') }}">+ Nova empresa</a>
</div>
<form class="filters" method="get">
    <label class="sr-only" for="q">Buscar</label><input id="q" name="q" placeholder="Razão social ou CNPJ…" value="{{ $busca }}">
    <button class="secondary">Filtrar</button>
    @if ($busca !== '')<a href="{{ route('empresas.index') }}">Limpar</a>@endif
</form>
<section class="panel flush">
    @if ($empresas->isEmpty())
        <x-vazio>Nenhuma empresa encontrada.</x-vazio>
    @else
        <div class="table-wrap"><table>
            <thead><tr><th>Razão social</th><th>CNPJ</th><th>Representante</th><th>Estágios</th></tr></thead>
            <tbody>
                @foreach ($empresas as $empresa)
                    <tr>
                        <td><a class="record-title" href="{{ route('empresas.show', $empresa) }}">{{ $empresa->nome }}</a></td>
                        <td class="muted">{{ \App\Support\Cnpj::formatar($empresa->cnpj) }}</td>
                        <td class="muted">{{ $empresa->representante ?? '—' }}</td>
                        <td>{{ $empresa->estagios_count }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table></div>
        {{ $empresas->links('components.paginacao') }}
    @endif
</section>
</x-layouts.app>
