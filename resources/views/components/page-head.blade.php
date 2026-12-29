@props(['eyebrow' => null, 'title', 'back' => null])
<div class="mb-5 flex flex-wrap items-end justify-between gap-x-4 gap-y-3">
    <div class="flex items-center gap-3.5">
        @if ($back)<a href="{{ $back }}" class="round" aria-label="Back"><span aria-hidden="true">←</span></a>@endif
        <div>@if ($eyebrow)<p class="eyebrow">{{ $eyebrow }}</p>@endif<h1>{{ $title }}</h1></div>
    </div>
    @if ($slot->isNotEmpty())<div class="flex flex-wrap items-center gap-2">{{ $slot }}</div>@endif
</div>
