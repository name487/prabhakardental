@props(['items'])
<nav class="pager" aria-label="Pages">
    <span>Page <strong class="text-slate-900">{{ $items->currentPage() }}</strong>@if ($items->lastPage() > 1) of {{ $items->lastPage() }}@endif</span>
    <span class="flex gap-2">
        @foreach (['‹ Previous' => $items->previousPageUrl(), 'Next ›' => $items->nextPageUrl()] as $label => $url)
            @if ($url)<a class="btn btn-secondary btn-sm" href="{{ $url }}">{{ $label }}</a>@else<span class="btn btn-secondary btn-sm opacity-50" aria-disabled="true">{{ $label }}</span>@endif
        @endforeach
    </span>
</nav>
