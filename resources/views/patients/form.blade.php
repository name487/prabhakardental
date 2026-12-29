@php($editing = $patient !== null)
<x-layout :title="$editing ? 'Edit patient' : 'New patient'" :wide="$forVisit">
    <x-page-head :eyebrow="$forVisit ? 'New visit' : 'Records'" :title="$editing ? 'Edit '.$patient->name : 'New patient'" :back="$forVisit ? null : ($editing ? route('patients.show', $patient) : route('patients.index'))"/>
    @if ($forVisit)<x-visit-steps :current="1"/>@endif
    <form method="post" action="{{ $editing ? route('patients.update', $patient) : route('patients.store') }}" class="space-y-5"
        x-data="patientForm('{{ route('patients.duplicates') }}', {{ $patient?->id ?? 'null' }})">
        @csrf @if ($editing) @method('put') @endif

        @if (session('duplicates'))
            <div class="rounded-xl border border-amber-300 bg-amber-50 p-5 text-sm">
                <p class="font-semibold text-amber-900">This person may already be registered</p>
                <ul class="my-3 space-y-1">@foreach (session('duplicates') as $match)<li><a class="link" href="{{ route('patients.show', $match['id']) }}">{{ $match['label'] }}</a></li>@endforeach</ul>
                <label class="tick inline-flex"><input type="checkbox" name="confirm_duplicate" value="1">This is a different person (for example a family member). Register them anyway.</label>
            </div>
        @endif

        <section class="card">
            <div class="card-head"><h2>Patient details</h2><p class="hint">Fields marked * are required</p></div>
            <div class="grid gap-4 p-5 md:grid-cols-3">
                <x-field name="name" label="Patient name" :value="$patient?->name" required maxlength="120" @input="check()" autofocus/>
                <x-field name="mobile" label="Mobile number" type="tel" inputmode="tel" :value="$patient?->mobile" required @input="check()"/>
                <div>
                    <div class="mb-1 flex justify-between text-[13px]"><span class="font-medium text-slate-700" x-text="ageMode === 'age' ? 'Age in years *' : 'Date of birth *'"></span>
                        <button type="button" class="link" @click="ageMode = ageMode === 'age' ? 'dob' : 'age'" x-text="ageMode === 'age' ? 'Enter date of birth' : 'Enter age'"></button></div>
                    <input class="input" type="number" min="0" max="120" name="age" aria-label="Age in years" x-show="ageMode === 'age'" :disabled="ageMode !== 'age'" x-model="age" @input="check()" data-value="{{ old('age', $patient?->dob_is_estimated ? $patient->age() : '') }}">
                    <input class="input" type="date" max="{{ today()->toDateString() }}" name="date_of_birth" aria-label="Date of birth" x-show="ageMode === 'dob'" x-cloak :disabled="ageMode !== 'dob'" x-model="dob" @change="check()" data-value="{{ old('date_of_birth', $patient && ! $patient->dob_is_estimated ? $patient->date_of_birth->toDateString() : '') }}">
                    @error('age')<p class="mt-1 text-[13px] text-red-700">{{ $message }}</p>@enderror
                </div>
                <fieldset><legend class="label">Gender *</legend><div class="flex gap-2">
                    @foreach (\App\Enums\Gender::cases() as $gender)<label class="tick flex-1"><input type="radio" name="gender" value="{{ $gender->value }}" required @checked(old('gender', $patient?->gender->value) === $gender->value)>{{ $gender->label() }}</label>@endforeach
                </div></fieldset>
                <x-field name="registered_on" label="Registration date" type="date" :value="$patient?->registered_on->toDateString() ?? today()->toDateString()" max="{{ today()->toDateString() }}" required/>
                <x-field name="blood_group" label="Blood group" type="select"><option value="">Not known</option>@foreach (['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'] as $group)<option @selected(old('blood_group', $patient?->blood_group) === $group)>{{ $group }}</option>@endforeach</x-field>
            </div>
            <template x-if="matches.length">
                <div class="mx-5 mb-5 rounded-lg border border-amber-300 bg-amber-50 p-4 text-sm" role="status">
                    <p class="font-semibold text-amber-900">Possible match already registered:</p>
                    <template x-for="match in matches" :key="match.code"><p class="mt-1"><a class="link" :href="match.url" x-text="match.name"></a> <span class="text-slate-600" x-text="`${match.code} · ${match.mobile} · ${match.age}${match.archived ? ' · archived' : ''}`"></span></p></template>
                </div>
            </template>
        </section>

        <section class="card" x-show="minor" x-cloak x-transition>
            <div class="card-head"><h2>Parent or guardian</h2><p class="hint">Required for patients under 18</p></div>
            <div class="grid gap-4 p-5 md:grid-cols-3">
                <x-field name="guardian_name" label="Name" :value="$patient?->guardian_name"/>
                <x-field name="guardian_relation" label="Relationship" type="select"><option value="">Choose</option>@foreach (['Mother', 'Father', 'Guardian', 'Other relative'] as $relation)<option @selected(old('guardian_relation', $patient?->guardian_relation) === $relation)>{{ $relation }}</option>@endforeach</x-field>
                <x-field name="guardian_phone" label="Phone" type="tel" :value="$patient?->guardian_phone"/>
            </div>
        </section>

        <details class="card" @if ($editing || $errors->any()) open @endif>
            <summary class="px-5 py-3.5 font-semibold text-slate-900">Address and emergency contact</summary>
            <div class="grid gap-4 border-t border-slate-100 p-5 md:grid-cols-2">
                <x-field name="address" label="Address" type="textarea" :value="$patient?->address"/>
                <x-field name="email" label="Email" type="email" :value="$patient?->email"/>
                <x-field name="emergency_contact_name" label="Emergency contact name" :value="$patient?->emergency_contact_name"/>
                <x-field name="emergency_contact_phone" label="Emergency contact phone" type="tel" :value="$patient?->emergency_contact_phone"/>
            </div>
        </details>

        @unless ($editing)
            <details class="card" open>
                <summary class="px-5 py-3.5 font-semibold text-slate-900">Medical history</summary>
                <div class="border-t border-slate-100 p-5"><x-history-fields :conditions="$conditions"/></div>
            </details>
            <section class="card">
                <div class="card-head"><h2>Consent</h2></div>
                <div class="space-y-3 p-5">
                    <p class="rounded-lg bg-slate-50 p-4 text-sm text-slate-700">{{ \App\Models\Setting::consentNotice() }}</p>
                    <div class="grid gap-2 md:grid-cols-3">
                        <label class="tick"><input type="checkbox" name="consent_data" value="1" required @checked(old('consent_data'))>Agrees to the notice above *</label>
                        <label class="tick"><input type="checkbox" name="consent_treatment" value="1" @checked(old('consent_treatment'))>Agrees to dental examination</label>
                        <label class="tick"><input type="checkbox" name="consent_whatsapp" value="1" @checked(old('consent_whatsapp'))>Agrees to WhatsApp reminders</label>
                    </div>
                    <x-field name="consent_given_by" label="Consent given by" class="max-w-sm" hint="Leave blank if the patient (or the guardian named above) gave it"/>
                </div>
            </section>
            @if ($forVisit)
                <section class="card"><div class="card-head"><h2>This visit</h2></div><div class="p-5"><x-visit-reason :complaints="$complaints" field="visit_type"/></div></section>
                <section class="card"><div class="card-head"><h2>Today's vital signs</h2><p class="hint">Optional. Leave blank to skip</p></div><x-vital-fields class="p-5"/></section>
            @endif
        @endunless
        <div class="flex gap-3">
            <button class="btn btn-primary px-6">{{ $editing ? 'Save changes' : ($forVisit ? 'Register and continue' : 'Register patient') }}</button>
            <a href="{{ $editing ? route('patients.show', $patient) : ($forVisit ? route('visits.create') : route('home')) }}" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</x-layout>
