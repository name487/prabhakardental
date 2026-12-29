@props(['status' => null, 'tone' => null])
<span {{ $attributes->merge(['class' => 'badge tone-'.($tone ?? $status->tone())]) }}>{{ $status?->label() ?? $slot }}</span>
