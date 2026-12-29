{{-- Booking without leaving the patient's file. Free times load when the dialog opens. --}}
<x-modal id="book" title="Book appointment">
    <form method="post" action="{{ route('appointments.store') }}" class="space-y-4" x-data="appointmentForm('{{ route('appointments.slots') }}', { date: '{{ today()->toDateString() }}', time: '', duration: {{ $booking['slotMinutes'] }}, except: null, wait: true })" @book-open.window="load()">@csrf
        <input type="hidden" name="patient_id" value="{{ $patient->id }}"><input type="hidden" name="back" value="patient"><input type="hidden" name="type" value="{{ $booking['returning'] ? 'follow_up' : 'new' }}"><input type="hidden" name="duration" :value="duration">
        <div class="flex items-center gap-3 rounded-lg border border-brand-600 bg-brand-50 p-3 text-sm"><span class="avatar" aria-hidden="true">{{ $patient->initials() }}</span><span class="flex-1"><strong class="block text-slate-900">{{ $patient->name }}</strong><span class="code text-slate-500">{{ $patient->patient_code }}</span></span><a class="link" href="{{ route('appointments.create') }}">Change</a></div>
        <div class="grid grid-cols-2 gap-3">
            <div><label class="label" for="book-date">Date *</label><input id="book-date" type="date" name="date" class="input" x-model="date" min="{{ today()->toDateString() }}" required></div>
            <div><label class="label" for="book-time">Time *</label><select id="book-time" name="time" class="input" x-model="time" required :disabled="loading"><option value="" x-text="loading ? 'Loading…' : 'Choose a free time'"></option><template x-for="slot in slots.filter((s) => s.free)" :key="slot.time"><option :value="slot.time" x-text="label(slot.time)"></option></template></select></div>
        </div>
        <p x-show="error" class="text-sm text-red-700" x-text="error"></p>
        <p x-show="ready && !loading && !error && !slots.some((s) => s.free)" class="hint">No free time on this day. Choose another date.</p>
        <div><label class="label" for="book-treatment">Treatment</label><select id="book-treatment" name="treatment_id" class="input" data-treatments @change="treatment($event)"><option value="">Consultation only</option>@foreach ($booking['treatments'] as $t)<option value="{{ $t->id }}" data-minutes="{{ $t->duration_minutes }}">{{ $t->name }}</option>@endforeach</select>@can('treatments.add')<button type="button" class="link mt-1 text-[13px]" data-open="quick-treatments">+ Add new treatment</button>@endcan</div>
        <div><label class="label" for="book-reason">Reason / notes</label><input id="book-reason" name="complaint" class="input" maxlength="250" placeholder="e.g. Severe pain on lower right molar"></div>
        <div class="flex justify-end gap-2"><button type="button" class="btn btn-secondary" data-close>Cancel</button><button class="btn btn-primary">Book appointment</button></div>
    </form>
</x-modal>
@can('treatments.add')<x-quick-add library="treatments"/>@endcan
