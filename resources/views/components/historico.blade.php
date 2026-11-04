{{-- Linha do tempo de eventos (render_events do Campus). --}}
@props(['eventos'])
@if ($eventos->isEmpty())
    <p class="muted">Nenhuma movimentação registrada.</p>
@else
    <ol class="timeline">
        @foreach ($eventos as $evento)
            <li>
                <strong>{{ $evento->acao }}</strong>
                <span>{{ $evento->criado_em->format('d/m/Y H:i') }} · {{ $evento->usuario?->nome_completo ?? 'Usuário removido' }}</span>
                @if ($evento->nota !== '')
                    <p>{!! nl2br(e($evento->nota)) !!}</p>
                @endif
            </li>
        @endforeach
    </ol>
@endif
