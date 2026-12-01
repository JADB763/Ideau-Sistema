{{-- Situação colorida (badge do Campus). --}}
@props(['texto'])
@php
    $classe = match (true) {
        in_array($texto, ['Aprovado', 'Concluído', 'Ativo', 'Documentos Entregues', 'Finalizado'], true) => 'good',
        in_array($texto, ['Não autorizado', 'Inativo', 'Não aprovado', 'Reprovado'], true) => 'bad',
        str_contains($texto, 'Aguardando') || str_contains($texto, 'análise') || str_contains($texto, 'Incompletos') || str_contains($texto, 'Esperando') => 'pending',
        default => '',
    };
@endphp
<span class="badge {{ $classe }}">{{ $texto }}</span>
