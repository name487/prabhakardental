<div class="grid gap-4 md:grid-cols-3">
    <x-field name="registered_on" label="Registration date" type="date" :value="$patient?->registered_on->toDateString() ?? today()->toDateString()" max="{{ today()->toDateString() }}" required/>
    <x-field name="blood_group" label="Blood group" type="select"><option value="">Not known</option>@foreach (['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'] as $group)<option @selected(old('blood_group', $patient?->blood_group) === $group)>{{ $group }}</option>@endforeach</x-field>
    <x-field name="email" label="Email" type="email" :value="$patient?->email"/>
    <x-field name="emergency_contact_name" label="Emergency contact name" :value="$patient?->emergency_contact_name"/>
    <x-field name="emergency_contact_phone" label="Emergency contact phone" type="tel" :value="$patient?->emergency_contact_phone"/>
</div>
