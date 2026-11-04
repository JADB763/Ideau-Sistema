<x-layouts.app titulo="TCC e defesa" pagina="tcc">
<div class="page-heading">
    <div><div class="eyebrow">ACOMPANHAMENTO</div><h1>TCC e defesa</h1><p>Da proposta à defesa, com cada decisão registrada.</p></div>
    @can('create', \App\Models\Tcc::class)<a class="button" href="{{ route('tccs.create') }}">+ Nova proposta</a>@endcan
</div>
<form class="filters" method="get">
    <label class="sr-only" for="q">Buscar</label><input id="q" name="q" placeholder="Título ou aluno…" value="{{ $busca }}">
    <label class="sr-only" for="status">Etapa</label>
    <select id="status" name="status">
        <option value="">Todas as etapas</option>
        @foreach (\App\Enums\TccStatus::cases() as $opcao)
            <option value="{{ $opcao->value }}" @selected($status === $opcao)>{{ $opcao->value }}</option>
        @endforeach
    </select>
    <button class="secondary">Filtrar</button>
    @if ($busca !== '' || $status)<a href="{{ route('tccs.index') }}">Limpar</a>@endif
</form>
<section class="panel flush">
    @if ($tccs->isEmpty())
        <x-vazio>{{ auth()->user()->isAluno() ? 'Comece pela sua proposta: tema, resumo e o orientador pretendido.' : 'Nenhum TCC encontrado.' }}</x-vazio>
    @else
        <div class="table-wrap"><table>
            <thead><tr><th>TCC</th><th>Aluno</th><th>Orientador</th><th>Etapa</th><th><span class="sr-only">Abrir</span></th></tr></thead>
            <tbody>
                @foreach ($tccs as $tcc)
                    <tr>
                        <td><a class="record-title" href="{{ route('tccs.show', $tcc) }}">{{ $tcc->titulo }}</a></td>
                        <td class="muted">{{ $tcc->aluno->nome_completo }}</td>
                        <td class="muted">{{ $tcc->orientador->nome_completo }}</td>
                        <td><x-badge :texto="$tcc->status->value" /></td>
                        <td><a href="{{ route('tccs.show', $tcc) }}" aria-label="Abrir {{ $tcc->titulo }}">→</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table></div>
        {{ $tccs->links('components.paginacao') }}
    @endif
</section>
</x-layouts.app>
