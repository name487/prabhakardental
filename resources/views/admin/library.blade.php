<x-layout :title="$definition['title']">
    <x-page-head eyebrow="Lists and prices" title="Catalog"/><x-library-nav/>
    @foreach ($suggestions as $key => $values)<datalist id="list-{{ $key }}">@foreach ($values as $value)<option value="{{ $value }}">@endforeach</datalist>@endforeach
    <section class="card"><div class="card-head"><div><h2>{{ $definition['title'] }}</h2><p class="hint">{{ $definition['hint'] }}</p></div><form class="flex gap-2">
        @if ($library === 'options')<select name="group" class="input w-48" data-submit aria-label="List"><option value="">All lists</option>@foreach ($definition['fields']['group']['options'] as $key => $label)<option value="{{ $key }}" @selected(request('group') === $key)>{{ $label }}</option>@endforeach</select>@endif
        <input type="search" name="q" value="{{ request('q') }}" class="input w-48" placeholder="Search" aria-label="Search"><button type="button" class="btn btn-primary" data-open="add"><x-icon name="plus"/>Add</button></form></div>
        @if ($entries->isEmpty()) <x-empty>No entries.</x-empty> @else
        <div class="overflow-x-auto"><table class="table"><thead><tr>@foreach ($definition['columns'] as $column)<th>{{ $definition['fields'][$column]['label'] }}</th>@endforeach<th></th></tr></thead><tbody>
            @foreach ($entries as $entry)<tr class="{{ $entry->is_active ? '' : 'text-slate-400' }}">@foreach ($definition['columns'] as $column)<td>@php($cell = $entry->$column)
                @if ($column === 'color')<span class="inline-block size-5 rounded border border-slate-300" style="background: {{ $cell }}"></span>@elseif (is_bool($cell)){{ $cell ? 'Yes' : 'No' }}@elseif ($column === 'price')<span class="tabular-nums">@money($cell)</span>@elseif (isset($definition['fields'][$column]['options'])){{ $definition['fields'][$column]['options'][$cell instanceof BackedEnum ? $cell->value : $cell] ?? '–' }}@else{{ $cell ?? '–' }}@endif</td>@endforeach
                <td><div class="flex justify-end gap-2"><button type="button" class="btn btn-secondary btn-sm" data-open="edit-{{ $entry->id }}">Edit</button><form method="post" action="{{ route('libraries.toggle', [$library, $entry->id]) }}">@csrf<button class="btn btn-secondary btn-sm">{{ $entry->is_active ? 'Switch off' : 'Switch on' }}</button></form></div></td></tr>@endforeach
        </tbody></table></div>
        @foreach ($entries as $entry)<x-modal id="edit-{{ $entry->id }}" title="Edit" width="max-w-2xl">@include('admin.library-form')</x-modal>@endforeach
        @if ($entries->hasPages())<div class="px-5 py-3">{{ $entries->links() }}</div>@endif @endif</section>
    <x-modal id="add" title="Add to {{ mb_strtolower($definition['title']) }}" width="max-w-2xl">@include('admin.library-form', ['entry' => null])</x-modal>
</x-layout>
