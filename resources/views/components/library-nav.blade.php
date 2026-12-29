<div class="mb-5"><nav class="segmented" aria-label="Catalog">
    @foreach (collect(\App\Http\Controllers\Admin\LibraryController::definitions())->sortBy(fn ($item, $key) => ['medicines' => 0, 'treatments' => 1][$key] ?? 2) as $key => $item)@can($item['ability'])<a class="segment {{ request()->route('library') === $key ? 'segment-on' : '' }}" href="{{ route('libraries.index', $key) }}" @if (request()->route('library') === $key) aria-current="page" @endif>{{ $item['title'] }}</a>@endcan @endforeach
    <a class="segment {{ request()->routeIs('templates.*') ? 'segment-on' : '' }}" href="{{ route('templates.index') }}">Prescription templates</a>
</nav></div>
