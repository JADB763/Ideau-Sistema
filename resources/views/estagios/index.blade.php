<x-layouts.app titulo="Estágios" pagina="estagio">
<div class="page-heading">
    <div><div class="eyebrow">ACOMPANHAMENTO</div><h1>Estágios</h1><p>{{ auth()->user()->isCoordenacao() ? 'Organize os vínculos entre alunos, empresas e orientadores.' : (auth()->user()->isAluno() ? 'Seus estágios cadastrados pela coordenação.' : 'Estágios em que você é o orientador.') }}</p></div>
    @can('create', \App\Models\Estagio::class)<a class="button" href="{{ route('estagios.create') }}">+ Novo estágio</a>@endcan
</div>
<form class="filters" method="get">
    <label class="sr-only" for="q">Buscar</label><input id="q" name="q" placeholder="Aluno ou empresa…" value="{{ $busca }}">
    <label class="sr-only" for="status">Situação</label>
    <select id="status" name="status">
        <option value="">Todas as situações</option>
        @foreach (\App\Enums\EstagioStatus::cases() as $opcao)
            <option value="{{ $opcao->value }}" @selected($status === $opcao)>{{ $opcao->value }}</option>
        @endforeach
    </select>
    <button class="secondary">Filtrar</button>
    @if ($busca !== '' || $status)<a href="{{ route('estagios.index') }}">Limpar</a>@endif
</form>
<section class="panel flush">
    @if ($estagios->isEmpty())
        <x-vazio>{{ auth()->user()->isCoordenacao() ? 'Cadastre alunos, professores e empresas e vincule-os em um estágio.' : 'Nenhum estágio encontrado.' }}</x-vazio>
    @else
        <div class="table-wrap"><table>
            <thead><tr><th>Estágio</th><th>Orientador</th><th>Período</th><th>Situação</th><th><span class="sr-only">Abrir</span></th></tr></thead>
            <tbody>
                @foreach ($estagios as $estagio)
                    <tr>
                        <td><a class="record-title" href="{{ route('estagios.show', $estagio) }}">{{ $estagio->titulo }}</a></td>
                        <td class="muted">{{ $estagio->orientador?->nome_completo ?? '—' }}</td>
                        <td class="muted">{{ $estagio->data_inicio->format('d/m/Y') }} a {{ $estagio->data_termino->format('d/m/Y') }}</td>
                        <td><x-badge :texto="$estagio->status->value" /></td>
                        <td><a href="{{ route('estagios.show', $estagio) }}" aria-label="Abrir {{ $estagio->titulo }}">→</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table></div>
        {{ $estagios->links('components.paginacao') }}
    @endif
</section>
</x-layouts.app>
