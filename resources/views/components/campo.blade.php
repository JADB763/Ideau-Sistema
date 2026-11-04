{{-- Campo de formulário (render_field do Campus). type: text, email, date, time, number, password, textarea, select, checkbox, file. --}}
@props(['name', 'label', 'type' => 'text', 'value' => null, 'options' => [], 'required' => true, 'full' => false])
@php
    $valor = $value instanceof \BackedEnum ? $value->value : ($value instanceof \DateTimeInterface ? $value->format('Y-m-d') : $value);
    $valor = in_array($type, ['password', 'file'], true) ? '' : old($name, $valor);
@endphp
@if ($type === 'checkbox')
    <label class="check full"><input type="checkbox" name="{{ $name }}" value="1" @checked($valor === '1') @required($required) {{ $attributes }}> {{ $label }}</label>
@else
<label @class(['full' => $full || in_array($type, ['textarea', 'file'], true)])>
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
    @elseif ($type === 'file')
        <input type="file" name="{{ $name }}" accept=".pdf,application/pdf" @required($required) {{ $attributes }}>
    @else
        <input type="{{ $type }}" name="{{ $name }}" value="{{ $valor }}" @required($required) {{ $attributes->merge($type === 'text' ? ['maxlength' => 180] : []) }}>
    @endif
</label>
@endif
