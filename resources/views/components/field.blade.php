@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null, 'required' => false])
@php($key = str_replace(['[', ']'], ['.', ''], $name))
<div {{ $attributes->only('class') }}>
    <label class="label" for="f-{{ $key }}">{{ $label }}@if ($required)<span class="text-red-700" title="Required"> *</span>@endif</label>
    @if ($type === 'textarea')
        <textarea id="f-{{ $key }}" name="{{ $name }}" @required($required) {{ $attributes->except('class')->merge(['rows' => 2]) }} class="input">{{ old($key, $value) }}</textarea>
    @elseif ($type === 'select')
        <select id="f-{{ $key }}" name="{{ $name }}" @required($required) {{ $attributes->except('class') }} class="input">{{ $slot }}</select>
    @else
        <input id="f-{{ $key }}" type="{{ $type }}" name="{{ $name }}" value="{{ $type === 'password' ? '' : old($key, $value) }}" @required($required) {{ $attributes->except('class') }} class="input">
    @endif
    @if ($hint)<p class="hint mt-1">{{ $hint }}</p>@endif
    @error($key)<p class="mt-1 text-[13px] text-red-700">{{ $message }}</p>@enderror
</div>
