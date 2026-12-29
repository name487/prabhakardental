<div class="mb-5 flex gap-1 overflow-x-auto border-b border-slate-200">
    @foreach (\App\Http\Controllers\Admin\LibraryController::definitions() as $key => $item)@can($item['ability'])<a class="tab {{ request()->route('library') === $key ? 'tab-on' : '' }}" href="{{ route('libraries.index', $key) }}">{{ $item['title'] }}</a>@endcan @endforeach
    <a class="tab {{ request()->routeIs('templates.*') ? 'tab-on' : '' }}" href="{{ route('templates.index') }}">Prescription templates</a>
</div>
