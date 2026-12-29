@php($editing = $patient !== null)
<x-layout :title="$editing ? 'Edit patient' : 'New patient'" :wide="$forVisit">
    @if ($forVisit)<x-page-head eyebrow="New visit" title="New patient"/><x-visit-steps :current="1"/>@endif
    <form method="post" action="{{ $editing ? route('patients.update', $patient) : route('patients.store') }}" class="card mx-auto max-w-3xl p-5"
        x-data="patientForm('{{ route('patients.duplicates') }}', {{ $patient?->id ?? 'null' }})">
        @csrf @if ($editing) @method('put') @endif
        <div class="mb-4 flex flex-wrap items-baseline justify-between gap-2"><h1 class="text-xl!">{{ $editing ? 'Edit '.$patient->name : 'Register new patient' }}</h1><span class="code text-slate-500">{{ $editing ? $patient->patient_code : 'ID assigned automatically' }}</span></div>

        @if (session('duplicates'))
            <div class="mb-4 rounded-xl border border-amber-300 bg-amber-50 p-5 text-sm">
                <p class="font-semibold text-amber-900">This person may already be registered</p>
                <ul class="my-3 space-y-1">@foreach (session('duplicates') as $match)<li><a class="link" href="{{ route('patients.show', $match['id']) }}">{{ $match['label'] }}</a></li>@endforeach</ul>
                <label class="tick inline-flex"><input type="checkbox" name="confirm_duplicate" value="1">This is a different person (for example a family member). Register them anyway.</label>
            </div>
        @endif

        <div class="grid grid-cols-2 gap-4 sm:grid-cols-6">
            <x-field class="col-span-2 sm:col-span-3" name="name" label="Full name" :value="$patient?->name" required maxlength="120" @input="check()" autofocus/>
            <div class="sm:col-span-2">
                <div class="mb-1 flex justify-between gap-2 text-[13px]"><label class="font-medium text-slate-700" :for="ageMode === 'age' ? 'f-age' : 'f-dob'"><span x-text="ageMode === 'age' ? 'Age' : 'Date of birth'">Age</span><span class="text-red-700"> *</span></label>
                    <button type="button" class="link" @click="ageMode = ageMode === 'age' ? 'dob' : 'age'" x-text="ageMode === 'age' ? 'Use birth date' : 'Use age'"></button></div>
                <input id="f-age" class="input" type="number" min="0" max="120" name="age" placeholder="Years" x-show="ageMode === 'age'" :disabled="ageMode !== 'age'" :required="ageMode === 'age'" x-model="age" @input="check()" data-value="{{ old('age', $patient?->dob_is_estimated ? $patient->age() : '') }}">
                <input id="f-dob" class="input" type="date" max="{{ today()->toDateString() }}" name="date_of_birth" x-show="ageMode === 'dob'" x-cloak :disabled="ageMode !== 'dob'" :required="ageMode === 'dob'" x-model="dob" @change="check()" data-value="{{ old('date_of_birth', $patient && ! $patient->dob_is_estimated ? $patient->date_of_birth->toDateString() : '') }}">
                @error('age')<p class="mt-1 text-[13px] text-red-700">{{ $message }}</p>@enderror
            </div>
            <x-field name="gender" label="Gender" type="select" required><option value="">Choose</option>@foreach (\App\Enums\Gender::cases() as $gender)<option value="{{ $gender->value }}" @selected(old('gender', $patient?->gender->value) === $gender->value)>{{ $gender->label() }}</option>@endforeach</x-field>
            <x-field class="col-span-2 sm:col-span-3" name="mobile" label="Mobile number" type="tel" inputmode="tel" :value="$patient?->mobile" required placeholder="98XXXXXXXX" @input="check()"/>
            <x-field class="col-span-2 sm:col-span-3" name="registered_on" label="Registration date" type="date" :value="$patient?->registered_on->toDateString() ?? today()->toDateString()" max="{{ today()->toDateString() }}" required/>
            <x-field class="col-span-2 sm:col-span-6" name="address" label="Area / address" :value="$patient?->address" maxlength="500"/>
        </div>
        <template x-if="matches.length">
            <div class="mt-4 rounded-lg border border-amber-300 bg-amber-50 p-4 text-sm" role="status">
                <p class="font-semibold text-amber-900">Possible match already registered:</p>
                <template x-for="match in matches" :key="match.code"><p class="mt-1"><a class="link" :href="match.url" x-text="match.name"></a> <span class="text-slate-600" x-text="`${match.code} · ${match.mobile} · ${match.age}${match.archived ? ' · archived' : ''}`"></span></p></template>
            </div>
        </template>

        <section class="form-part" x-show="minor" x-cloak><h3>Parent or guardian</h3><p class="hint">Required for patients under 18</p>
            <div class="grid gap-4 sm:grid-cols-3">
                <x-field name="guardian_name" label="Name" :value="$patient?->guardian_name" ::required="minor"/>
                <x-field name="guardian_relation" label="Relationship" type="select"><option value="">Choose</option>@foreach (['Mother', 'Father', 'Guardian', 'Other relative'] as $relation)<option @selected(old('guardian_relation', $patient?->guardian_relation) === $relation)>{{ $relation }}</option>@endforeach</x-field>
                <x-field name="guardian_phone" label="Phone" type="tel" :value="$patient?->guardian_phone"/>
            </div>
        </section>

        @if ($editing)
            <section class="form-part"><h3>More details</h3>@include('patients.more-details')</section>
        @else
            <x-history-fields :conditions="$conditions">
                <section class="form-part"><h3>Vitals</h3><x-vital-fields/></section>
                <x-slot:more>@include('patients.more-details')</x-slot:more>
            </x-history-fields>
            @if ($forVisit)<section class="form-part"><h3>This visit</h3><x-visit-reason :complaints="$complaints" field="visit_type"/></section>@endif
            <section class="form-part"><h3>Consent</h3>
                <p class="rounded-lg bg-slate-50 p-3 text-[13px] text-slate-600">{{ \App\Models\Setting::consentNotice() }}</p>
                <div class="grid gap-2 sm:grid-cols-3">
                    <label class="tick"><input type="checkbox" name="consent_data" value="1" required @checked(old('consent_data'))>Agrees to the notice above *</label>
                    <label class="tick"><input type="checkbox" name="consent_treatment" value="1" @checked(old('consent_treatment'))>Agrees to dental examination</label>
                    <label class="tick"><input type="checkbox" name="consent_whatsapp" value="1" @checked(old('consent_whatsapp'))>Agrees to WhatsApp reminders</label>
                </div>
                <x-field name="consent_given_by" label="Consent given by" class="max-w-sm" hint="Leave blank if the patient (or the guardian named above) gave it"/>
            </section>
        @endif
        <div class="mt-5 flex justify-end gap-2">
            <a href="{{ $editing ? route('patients.show', $patient) : ($forVisit ? route('visits.create') : route('patients.index')) }}" class="btn btn-secondary">Cancel</a>
            <button class="btn btn-primary">{{ $editing ? 'Save changes' : ($forVisit ? 'Register and continue' : 'Register patient') }}</button>
        </div>
    </form>
</x-layout>
