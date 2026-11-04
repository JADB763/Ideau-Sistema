{{-- Barra de etapas (.steps do Campus). $etapas: lista de enums em ordem; $atual: etapa atual. --}}
@props(['etapas', 'atual', 'rotulo' => 'Etapas'])
@php $posicao = array_search($atual, $etapas, true); @endphp
<div class="steps" aria-label="{{ $rotulo }}">
    @foreach ($etapas as $i => $etapa)
        <span @class(['current' => $i === $posicao, 'done' => $i < $posicao])>{{ $etapa->value }}</span>
    @endforeach
</div>
