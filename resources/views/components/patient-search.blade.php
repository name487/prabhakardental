@props(['pick' => false, 'visit' => false, 'selected' => null, 'name' => 'patient_id'])
<div class="relative" x-data="patientSearch('{{ route('patients.search') }}', { pick: @js($pick), visit: @js($visit ? route('visits.create') : null), selected: @js($selected) })" @click.outside="open = false">
    @if ($pick)
        <input type="hidden" name="{{ $name }}" :value="selected?.id ?? ''">
        <div x-show="selected" x-cloak class="flex min-h-11 items-center justify-between rounded-lg border border-brand-600 bg-brand-50 px-3 text-sm">
            <span><strong x-text="selected?.name"></strong> <span class="text-slate-600" x-text="selected ? `${selected.code} · ${selected.mobile}` : ''"></span></span>
            <button type="button" class="link" @click="selected = null; $nextTick(() => $refs.term.focus())">Change</button>
        </div>
    @endif
    <div @if ($pick) x-show="!selected" @endif class="relative">
        <x-icon name="search" class="pointer-events-none absolute top-3 left-3 size-5 text-slate-400"/>
        <input x-ref="term" x-model="term" type="search" autocomplete="off" class="input pl-10" placeholder="Search name, mobile or patient ID" aria-label="Search patients"
            @keydown.arrow-down.prevent="move(1)" @keydown.arrow-up.prevent="move(-1)" @keydown.enter.prevent="enter()" @keydown.escape="open = false">
    </div>
    <div x-show="open" x-cloak class="absolute inset-x-0 top-full z-50 mt-1 overflow-hidden rounded-lg border border-slate-200 bg-white shadow-xl">
        <template x-for="(patient, index) in results" :key="patient.id">
            <button type="button" @click="choose(patient)" class="flex w-full items-center justify-between gap-3 px-4 py-2.5 text-left text-sm hover:bg-brand-50" :class="index === active && 'bg-brand-50'">
                <span><span class="font-medium text-slate-900" x-text="patient.name"></span><span class="block text-[13px] text-slate-500" x-text="`${patient.code} · ${patient.age}`"></span></span>
                <span class="text-slate-600 tabular-nums" x-text="patient.mobile"></span>
            </button>
        </template>
        <p x-show="searched && !results.length" class="px-4 py-3 text-sm text-slate-500">No matching patient.
            @can('patients.manage')<a href="{{ route('patients.create', $visit ? ['visit' => 1] : []) }}" class="link">Register a new patient</a>@endcan</p>
    </div>
</div>
