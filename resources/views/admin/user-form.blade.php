@php($k = $entry?->id ?? 'new')
<form method="post" action="{{ $entry ? route('users.update', $entry) : route('users.store') }}" class="space-y-4" autocomplete="off">@csrf @if ($entry) @method('put') @endif
    <div class="grid gap-4 md:grid-cols-2">
        @foreach (['name' => ['Full name *', 'text'], 'email' => ['Email (used to sign in) *', 'email'], 'phone' => ['Phone', 'tel'], 'qualifications' => ['Qualifications (doctor)', 'text'], 'registration_number' => ['Registration number (doctor)', 'text']] as $field => [$label, $type])<div><label class="label" for="{{ $field.$k }}">{{ $label }}</label><input id="{{ $field.$k }}" type="{{ $type }}" name="{{ $field }}" value="{{ $entry?->$field }}" class="input" @required(in_array($field, ['name', 'email']))></div>@endforeach
        <div><label class="label" for="role{{ $k }}">Role *</label><select id="role{{ $k }}" name="role" class="input">@foreach ($roles as $role)<option value="{{ $role->value }}" @selected($entry?->role === $role)>{{ $role->label() }}</option>@endforeach</select></div>
        <div class="md:col-span-2"><label class="label" for="pw{{ $k }}">{{ $entry ? 'New password' : 'Temporary password *' }}</label><input id="pw{{ $k }}" type="password" name="password" class="input" autocomplete="new-password" @required(! $entry)><p class="hint mt-1">{{ $entry ? 'Leave blank to keep the present one.' : 'At least 10 characters, with letters and numbers.' }} They must change it when they next sign in.</p></div>
    </div>
    <label class="tick"><input type="checkbox" name="is_admin" value="1" @checked($entry?->is_admin)>Also give administrator access (for example, a doctor who runs the clinic)</label>
    <label class="tick"><input type="checkbox" name="is_active" value="1" @checked($entry?->is_active ?? true)>Account is active</label>
    <button class="btn btn-primary w-full">{{ $entry ? 'Save user' : 'Add user' }}</button>
</form>
