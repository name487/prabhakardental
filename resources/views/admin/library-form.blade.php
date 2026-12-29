<form method="post" action="{{ $entry ? route('libraries.update', [$library, $entry->id]) : route('libraries.store', $library) }}" class="space-y-4">@csrf @if ($entry) @method('put') @endif
    <div class="grid gap-4 {{ count($definition['fields']) > 4 ? 'md:grid-cols-2' : '' }}">
    @foreach ($definition['fields'] as $key => $field)
        @php($raw = $entry?->$key)@php($value = $raw instanceof BackedEnum ? $raw->value : $raw)@php($id = ($entry?->id ?? 'new').'-'.$key)
        <div>
            @if ($field['type'] === 'checkbox')<label class="tick mt-5"><input type="checkbox" name="{{ $key }}" value="1" @checked($entry ? $value : $key === 'per_tooth')>{{ $field['label'] }}</label>
            @else<label class="label" for="{{ $id }}">{{ $field['label'] }}@if (in_array('required', $field['rules'], true)) *@endif</label>
                @if ($field['type'] === 'select')<select id="{{ $id }}" name="{{ $key }}" class="input">@unless (in_array('required', $field['rules'], true))<option value="">Not specified</option>@endunless @foreach ($field['options'] as $option => $label)<option value="{{ $option }}" @selected($value === $option || (! $entry && request('group') === $option))>{{ $label }}</option>@endforeach</select>
                @elseif ($field['type'] === 'textarea')<textarea id="{{ $id }}" name="{{ $key }}" rows="4" class="input">{{ $value }}</textarea>
                @elseif (isset($suggestions[$key]))<input id="{{ $id }}" name="{{ $key }}" value="{{ $value }}" class="input" list="list-{{ $key }}" autocomplete="off">
                @else<input id="{{ $id }}" name="{{ $key }}" value="{{ $value ?? match ($key) { 'color' => '#0f766e', 'default_sessions' => 1, 'duration_minutes' => 30, 'language' => 'en', 'price' => 0, default => '' } }}" class="input {{ $field['type'] === 'color' ? 'p-1' : '' }}" type="{{ match ($field['type']) { 'number', 'money' => 'number', 'color' => 'color', default => 'text' } }}" @if ($field['type'] === 'money') min="0" step="0.01" @endif>@endif
            @endif
            @isset($field['help'])<p class="hint mt-1">{{ $field['help'] }}</p>@endisset
        </div>
    @endforeach
    </div>
    <button class="btn btn-primary w-full">{{ $entry ? 'Save' : 'Add' }}</button>
</form>
