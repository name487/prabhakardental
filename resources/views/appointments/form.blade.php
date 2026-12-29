@php($booked = ! $appointment || $appointment->status->value === 'booked')
<x-layout :title="$appointment ? 'Change appointment' : 'New appointment'">
    <x-page-head eyebrow="Dentist calendar" :title="$appointment ? 'Change appointment' : 'Book appointment'" :back="route('appointments.index', ['date' => $date])"/>
    @unless ($booked)<p class="card mb-5 p-5 text-sm">This appointment is {{ mb_strtolower($appointment->status->label()) }} and can no longer be changed.</p>@else
    <div class="grid items-start gap-5 lg:grid-cols-[1fr_18rem]">
    <form method="post" action="{{ $appointment ? route('appointments.update', $appointment) : route('appointments.store') }}" class="card space-y-5 p-5"
        x-data="appointmentForm('{{ route('appointments.slots') }}', { date: @js(old('date', $date)), time: @js(old('time', $time ?? '')), duration: {{ (int) old('duration', $appointment ? $appointment->starts_at->diffInMinutes($appointment->ends_at) : $slotMinutes) }}, except: {{ $appointment?->id ?? 'null' }} })">
        @csrf @if ($appointment) @method('put') @endif
        @if ($appointment)<p class="text-sm"><strong>{{ $patient->name }}</strong> · {{ $patient->patient_code }} · {{ $patient->mobile }}</p>
        @else
            @php($chosen = $patient ?? \App\Models\Patient::query()->find(old('patient_id')))
            <div><p class="label">Patient *</p><x-patient-search pick :selected="$chosen ? ['id' => $chosen->id, 'name' => $chosen->name, 'code' => $chosen->patient_code, 'mobile' => $chosen->mobile] : null"/></div>
            @if ($followUp)<input type="hidden" name="follow_up_id" value="{{ $followUp->id }}"><p class="hint">For follow-up due {{ $followUp->due_date->format('d M Y') }}: {{ $followUp->reason }}</p>@endif
        @endif
        <fieldset><legend class="label">Type *</legend><div class="flex gap-2">@foreach ($types as $type)<label class="tick"><input type="radio" name="type" value="{{ $type->value }}" required @checked(old('type', $appointment?->type->value ?? ($followUp ? 'follow_up' : 'new')) === $type->value)>{{ $type->label() }}</label>@endforeach</div></fieldset>
        <div class="grid gap-4 md:grid-cols-2">
            <x-field name="treatment_id" label="Treatment type" type="select" @change="treatment($event)"><option value="">Consultation only</option>@foreach ($treatments as $t)<option value="{{ $t->id }}" data-minutes="{{ $t->duration_minutes }}" @selected((int) old('treatment_id', $appointment?->treatment_id ?? $followUp?->patientTreatment?->treatment_id) === $t->id)>{{ $t->name }}</option>@endforeach</x-field>
            <div><label class="label" for="complaint">Dental complaint</label><input id="complaint" name="complaint" class="input" list="complaints" maxlength="250" value="{{ old('complaint', $appointment?->complaint) }}"><datalist id="complaints">@foreach ($complaints as $c)<option value="{{ $c }}">@endforeach</datalist></div>
            <div><label class="label" for="date">Date *</label><input id="date" type="date" name="date" class="input" x-model="date" min="{{ today()->toDateString() }}" required></div>
            <div><label class="label" for="duration">Length *</label><select id="duration" name="duration" class="input" x-model.number="duration">@foreach (collect([15, 20, 30, 45, 60, 90, 120, 180, $slotMinutes, ...$treatments->pluck('duration_minutes'), $appointment ? (int) $appointment->starts_at->diffInMinutes($appointment->ends_at) : 30])->unique()->sort() as $m)<option value="{{ $m }}">{{ $m }} minutes</option>@endforeach</select></div>
        </div>
        <div><p class="label">Time *</p><input type="hidden" name="time" :value="time">
            <p x-show="loading" class="hint">Loading times…</p><p x-show="error" class="text-sm text-red-700" x-text="error"></p>
            <p x-show="!loading && !error && !slots.length" class="hint">The clinic is closed on this day. Choose another date.</p>
            <div class="grid grid-cols-3 gap-2 sm:grid-cols-5 lg:grid-cols-6"><template x-for="slot in slots" :key="slot.time"><button type="button" class="chip justify-center tabular-nums disabled:line-through" :class="time === slot.time && 'chip-on'" :disabled="!slot.free" @click="time = slot.time" x-text="label(slot.time)"></button></template></div></div>
        <x-field name="notes" label="Notes" :value="$appointment?->notes"/>
        <div class="flex gap-3"><button class="btn btn-primary" :disabled="!time">{{ $appointment ? 'Save changes' : 'Book appointment' }}</button><a class="btn btn-secondary" href="{{ route('appointments.index', ['date' => $date]) }}">Back to calendar</a></div>
    </form>
    @if ($appointment)
        <section class="card space-y-3 p-5"><h2>Not coming?</h2>
            <form method="post" action="{{ route('appointments.close', $appointment) }}" class="space-y-3" data-confirm="Cancel this appointment?">@csrf<input type="hidden" name="status" value="cancelled">
                <select name="cancel_reason" class="input" aria-label="Reason for cancelling">@foreach (\App\Models\LookupOption::query()->active()->where('group', 'cancel_reason')->orderBy('sort_order')->pluck('value') as $reason)<option>{{ $reason }}</option>@endforeach</select><button class="btn btn-danger w-full">Cancel appointment</button></form>
            @if ($appointment->starts_at->isPast())<form method="post" action="{{ route('appointments.close', $appointment) }}" data-confirm="Mark as no show?">@csrf<input type="hidden" name="status" value="no_show"><button class="btn btn-secondary w-full">Did not come</button></form>@endif
        </section>
    @endif
    </div>
    @endunless
</x-layout>
