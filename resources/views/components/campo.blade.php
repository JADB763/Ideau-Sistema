{{-- Campo de formulário (render_field do Campus). type: text, email, date, number, password, textarea, select. --}}
@props(['name', 'label', 'type' => 'text', 'value' => null, 'options' => [], 'required' => true, 'full' => false])
@php
    $valor = $value instanceof \BackedEnum ? $value->value : ($value instanceof \DateTimeInterface ? $value->format('Y-m-d') : $value);
    $valor = $type === 'password' ? '' : old($name, $valor);
@endphp
<label @class(['full' => $full || $type === 'textarea'])>
    {{ $label }}@unless ($required) <span class="muted">(opcional)</span>@endunless
    @if ($type === 'select')
        <select name="{{ $name }}" @required($required) {{ $attributes }}>
            <option value="">Selecione…</option>
            @foreach ($options as $opcao => $rotulo)
                <option value="{{ $opcao }}" @selected((string) $valor === (string) $opcao)>{{ $rotulo }}</option>
            @endforeach
        </select>
    @elseif ($type === 'textarea')
        <textarea name="{{ $name }}" rows="4" maxlength="4000" @required($required) {{ $attributes }}>{{ $valor }}</textarea>
    @else
        <input type="{{ $type }}" name="{{ $name }}" value="{{ $valor }}" @required($required) {{ $attributes->merge($type === 'text' ? ['maxlength' => 180] : []) }}>
    @endif
</label>
