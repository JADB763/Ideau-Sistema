{{-- Tabela de TCCs e documentos (render_table do Campus). $linhas: titulo, detalhe, tipo, status, link. --}}
@if ($linhas->isEmpty())
    <div class="empty"><span>◇</span><h3>Nenhum registro por aqui.</h3><p>{{ $vazio }}</p></div>
@else
    <div class="table-wrap"><table>
        <thead><tr><th>Registro</th><th>Tipo</th><th>Situação</th><th><span class="sr-only">Abrir</span></th></tr></thead>
        <tbody>
            @foreach ($linhas as $linha)
                <tr>
                    <td><a class="record-title" href="{{ $linha['link'] }}">{{ $linha['titulo'] }}</a><br><small class="muted">{{ $linha['detalhe'] }}</small></td>
                    <td>{{ $linha['tipo'] }}</td>
                    <td><x-badge :texto="$linha['status']" /></td>
                    <td><a href="{{ $linha['link'] }}" aria-label="Abrir {{ $linha['titulo'] }}">→</a></td>
                </tr>
            @endforeach
        </tbody>
    </table></div>
@endif
