{{-- Linha do tempo de eventos (render_events do Campus). Com :entidade="true", mostra o registro de cada evento (página Histórico). --}}
@props(['eventos', 'entidade' => false])
@if ($eventos->isEmpty())
    <p class="muted">Nenhuma movimentação registrada.</p>
@else
    <ol class="timeline">
        @foreach ($eventos as $evento)
            <li>
                <strong>{{ $evento->acao }}</strong>
                <span>{{ $evento->criado_em->format('d/m/Y H:i') }} · {{ $evento->usuario?->nome_completo ?? 'Usuário removido' }}</span>
                @if ($entidade && $evento->entidade)
                    @php
                        [$rotulo, $link] = match ($evento->entidade_type) {
                            'tcc' => ['TCC: '.$evento->entidade->titulo, route('tccs.show', $evento->entidade)],
                            'documento' => [$evento->entidade->tipo->value.': '.$evento->entidade->estagio->titulo, route('documentos.show', $evento->entidade)],
                            'estagio' => ['Estágio: '.$evento->entidade->titulo, route('estagios.show', $evento->entidade)],
                            'usuario' => ['Conta: '.$evento->entidade->nome_completo, route('usuarios.show', $evento->entidade)],
                            'empresa' => ['Empresa: '.$evento->entidade->nome, route('empresas.show', $evento->entidade)],
                            default => [null, null],
                        };
                    @endphp
                    @if ($rotulo)<a class="small" href="{{ $link }}">{{ $rotulo }}</a>@endif
                @endif
                @if ($evento->nota !== '')
                    <p>{!! nl2br(e($evento->nota)) !!}</p>
                @endif
            </li>
        @endforeach
    </ol>
@endif
