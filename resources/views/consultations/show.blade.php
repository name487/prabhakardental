@php($history = $patient->latestHistory)
<x-layout :title="'Consultation: '.$patient->name" wide>
<script type="application/json" id="consultation-data">@json($config, JSON_HEX_TAG | JSON_HEX_AMP)</script>
<datalist id="instruction-list">@foreach ($config['options']['instruction'] ?? [] as $option)<option value="{{ $option }}">@endforeach</datalist>
<div x-data="consultation" class="pb-10">
    <x-page-head :eyebrow="$consultation->isDraft() ? 'New visit' : 'Visit on '.$consultation->created_at->format('d M Y')" :title="$patient->name">
        <span class="text-[13px]" role="status">
            <span x-show="state.draft && saveState === 'saved' && !busy" class="text-slate-500">All changes saved</span><span x-show="saveState === 'saving' || busy" x-cloak class="text-slate-500">Saving…</span>
            <span x-show="saveState === 'failed'" x-cloak class="font-medium text-red-700">Not saved <button type="button" class="link" @click="flush()">Try again</button></span>
            <span x-show="!state.draft" x-cloak class="badge tone-green">Completed</span></span>
        <button type="button" class="btn btn-secondary btn-sm" :class="tab === 'history' && 'text-brand-700!'" @click="tab = tab === 'history' ? 'chart' : 'history'" x-text="tab === 'history' ? 'Back to visit' : 'Patient history'">Patient history</button>
    </x-page-head>
    <x-visit-steps :current="3" :patient="$patient" :visit="$consultation->visit" in-page/>
    <div class="grid items-start gap-5 lg:grid-cols-[17.5rem_minmax(0,1fr)]">
    <x-patient-aside :patient="$patient" :visit="$consultation->visit"/>
    <div class="min-w-0">
    <div x-show="error" x-cloak role="alert" class="mb-4 flex items-start justify-between gap-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900"><span x-text="error"></span><button type="button" @click="error = ''" aria-label="Dismiss"><x-icon name="close" class="size-4"/></button></div>

    <div x-show="step === 3" class="segmented mb-4" role="tablist" aria-label="Consultation">
        <button type="button" role="tab" class="segment" :class="tab === 'chart' && 'segment-on'" :aria-selected="tab === 'chart'" @click="tab = 'chart'">Examination & diagnosis<span class="badge tone-gray" x-show="state.diagnoses.length" x-text="state.diagnoses.length"></span></button>
        <button type="button" role="tab" class="segment" :class="tab === 'treatment' && 'segment-on'" :aria-selected="tab === 'treatment'" @click="tab = 'treatment'">Treatment & plan<span class="badge tone-gray" x-show="visibleTreatments.length" x-text="visibleTreatments.length"></span></button>
    </div>
    {{-- Examination and diagnosis --}}
    <div x-show="tab === 'chart'" class="grid items-start gap-4 min-[1360px]:grid-cols-[minmax(0,1fr)_20rem]">
        <div class="space-y-4">
            <section class="card p-5"><fieldset :disabled="!state.draft" class="space-y-4">
                @foreach (['complaint' => ['Chief complaint', 'complaint'], 'findings' => ['Examination findings', 'finding']] as $field => [$label, $group])
                    <div><label class="label" for="{{ $field }}">{{ $label }}</label><div class="mb-2 flex flex-wrap gap-2" x-show="state.draft">@foreach ($config['options'][$group] ?? [] as $option)<button type="button" class="chip" :class="has(details.{{ $field }}, @js($option)) && 'chip-on'" @click="append(details, '{{ $field }}', @js($option)); saveDetails()">{{ $option }}</button>@endforeach</div>
                        <textarea id="{{ $field }}" rows="2" class="input" x-model="details.{{ $field }}" @input="saveDetails()"></textarea></div>
                @endforeach
                <div><label class="label" for="notes">Private clinical notes</label><textarea id="notes" rows="2" class="input" x-model="details.notes" @input="saveDetails()"></textarea><p class="hint mt-1">Not printed on the prescription</p></div></fieldset></section>
            <section class="card">
                <div class="card-head"><h2>Dental chart <span class="hint font-normal">FDI numbering</span></h2>
                    <div class="flex flex-wrap items-center gap-2"><button type="button" class="chip" :class="showPrimary && 'chip-on'" @click="showPrimary = !showPrimary">Milk teeth</button>
                        @foreach (['Upper' => $config['permanent']['upper'], 'Lower' => $config['permanent']['lower']] as $label => $teeth)<button type="button" class="chip" @click="toggleGroup(@js($teeth))">{{ $label }} arch</button>@endforeach
                        <button type="button" class="chip" x-show="selected.length" @click="selected = []">Clear selection</button></div></div>
                <div class="overflow-x-auto p-4"><div class="min-w-[38rem]">
                    <div class="mb-1 flex justify-between text-xs text-slate-500"><span>Patient's right</span><span>Patient's left</span></div>
                    @foreach ([['permanent', 'upper'], ['primary', 'upper'], ['primary', 'lower'], ['permanent', 'lower']] as [$set, $arch])
                        @php($row = $config[$set][$arch])@php($half = count($row) / 2)
                        <div @if ($set === 'primary') x-show="showPrimary" x-cloak @endif class="flex justify-center {{ $arch === 'lower' && $set === 'permanent' ? 'border-t border-slate-200 pt-2 mt-2' : '' }}">
                            @foreach (array_chunk($row, (int) $half) as $side => $teeth)<div class="grid {{ $set === 'primary' ? 'w-1/3 grid-cols-5' : 'flex-1 grid-cols-8' }} {{ $side === 0 ? 'border-r-2 border-slate-300 pr-1' : 'pl-1' }}">@foreach ($teeth as $number)<x-tooth :number="$number"/>@endforeach</div>@endforeach
                        </div>
                    @endforeach
                </div></div>
                <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 border-t border-slate-100 px-5 py-3 text-xs text-slate-600">
                    @foreach ($config['toothConditions'] as $condition)<span class="inline-flex items-center gap-1.5"><span class="size-3 rounded-sm border border-slate-400" style="background: {{ $condition->color }}"></span>{{ $condition->name }}{{ $condition->symbol !== 'H' ? " ({$condition->symbol})" : '' }}</span>@endforeach
                    <span class="w-full"></span>@foreach (['bg-violet-500' => 'Recommended', 'bg-blue-500' => 'Planned', 'bg-amber-500' => 'In progress', 'bg-emerald-500' => 'Completed'] as $class => $label)<span class="inline-flex items-center gap-1.5"><span class="h-1.5 w-5 rounded-full {{ $class }}"></span>Treatment {{ mb_strtolower($label) }}</span>@endforeach
                </div>
            </section>
            <section class="card" x-show="selected.length" x-cloak>
                <div class="card-head"><h2>Tooth <span x-text="teethLabel"></span></h2></div>
                <div class="space-y-4 p-5" x-show="state.draft"><div><p class="label">Mark condition</p><div class="flex flex-wrap gap-2">@foreach ($config['toothConditions'] as $condition)<button type="button" class="chip" :disabled="busy > 0" @click="markTeeth(@js(['id' => $condition->id]))"><span class="size-3.5 rounded-sm border border-slate-400" style="background: {{ $condition->color }}"></span>{{ $condition->name }}</button>@endforeach</div></div>
                    <div><p class="label">Surfaces (choose before marking, optional)</p><div class="flex flex-wrap gap-2">@foreach (['M' => 'Mesial', 'D' => 'Distal', 'O' => 'Occlusal', 'B' => 'Buccal', 'L' => 'Lingual'] as $code => $label)<button type="button" class="chip" :class="surfaces.includes('{{ $code }}') && 'chip-on'" @click="toggleSurface('{{ $code }}')">{{ $label }}</button>@endforeach</div></div></div>
                <template x-for="tooth in selected" :key="tooth"><div class="border-t border-slate-100 px-5 py-3 text-sm" x-show="state.teeth[tooth] || state.toothDiagnoses[tooth] || toothTreatments(tooth).length">
                    <p class="mb-1 font-medium">Record for tooth <span x-text="tooth"></span></p>
                    <template x-for="(row, i) in state.teeth[tooth]?.history ?? []" :key="'c' + i"><p class="text-slate-600"><span x-text="row.date"></span>: <span x-text="row.condition"></span><span x-text="row.surfaces ? ` (${row.surfaces})` : ''"></span></p></template>
                    <template x-for="(row, i) in state.toothDiagnoses[tooth] ?? []" :key="'d' + i"><p class="text-slate-600"><span x-text="row.date"></span>: diagnosed <span x-text="row.name"></span></p></template>
                    <template x-for="row in toothTreatments(tooth)" :key="'t' + row.id"><p class="text-slate-600"><span x-text="row.name"></span>: <span x-text="row.status_label"></span></p></template></div></template>
            </section>
        </div>
        <section class="card min-[1360px]:sticky min-[1360px]:top-20">
            <div class="card-head"><h2>Diagnosis</h2><span class="hint" x-text="selected.length ? `For tooth ${teethLabel}` : 'General (no tooth selected)'"></span></div>
            <div class="border-b border-slate-100 p-4" x-show="state.diagnoses.length" x-cloak><ul class="space-y-1.5"><template x-for="row in state.diagnoses" :key="row.id"><li class="flex items-center justify-between gap-2 rounded-lg bg-brand-50 px-3 py-1.5 text-sm"><span><span class="font-medium" x-text="row.name"></span><span x-show="row.tooth" x-text="` · tooth ${row.tooth}`"></span></span><button type="button" x-show="state.draft" class="rounded p-1.5 text-slate-500 hover:bg-white" @click="send('DELETE', `diagnoses/${row.id}`)" :aria-label="`Remove ${row.name}`"><x-icon name="close" class="size-4"/></button></li></template></ul></div>
            <div class="p-4" x-show="state.draft"><input type="search" class="input mb-3" x-model="diagnosisTerm" placeholder="Search diagnoses" aria-label="Search diagnoses">
                <div class="max-h-[26rem] space-y-3 overflow-y-auto"><template x-for="[group, list] in grouped(cfg.diagnoses, diagnosisTerm)" :key="group"><div><p class="label" x-text="group"></p><div class="space-y-1.5"><template x-for="diagnosis in list" :key="diagnosis.id"><button type="button" role="checkbox" :aria-checked="diagnosisOn(diagnosis)" class="chip w-full" :class="diagnosisOn(diagnosis) && 'chip-on'" :disabled="busy > 0" @click="toggleDiagnosis(diagnosis)"><span class="flex size-4 items-center justify-center rounded border border-current text-[10px]" x-text="diagnosisOn(diagnosis) ? '✓' : ''"></span><span x-text="diagnosis.name"></span></button></template></div></div></template></div>
                <div class="mt-4 flex gap-2 border-t border-slate-100 pt-4"><input class="input" x-model="customDiagnosis" @keydown.enter.prevent="addCustomDiagnosis()" maxlength="150" placeholder="Other diagnosis" aria-label="Other diagnosis"><button type="button" class="btn btn-secondary" @click="addCustomDiagnosis()" :disabled="!customDiagnosis.trim() || busy > 0">Add</button></div></div>
        </section>
    </div>
    <div x-show="tab === 'chart'"><div class="mt-5 flex justify-end"><button type="button" class="btn btn-primary" @click="tab = 'treatment'; window.scrollTo({ top: 0 })">Next: treatment</button></div></div>

    {{-- Treatment --}}
    <div x-show="tab === 'treatment'" x-cloak class="grid items-start gap-4 min-[1360px]:grid-cols-[minmax(0,1fr)_20rem]">
        <div class="space-y-4">
        <section class="card">
            <div class="card-head"><h2>Treatments</h2><label class="tick"><input type="checkbox" x-model="showClosed">Show earlier completed and cancelled</label></div>
            <x-empty x-show="!visibleTreatments.length">No treatments yet. Pick from the list to add one.</x-empty>
            <template x-for="t in visibleTreatments" :key="t.id"><div class="border-b border-slate-100 p-5 last:border-0">
                <div class="mb-3 flex flex-wrap items-center gap-3"><div class="min-w-64 flex-1"><p class="font-semibold"><span x-text="t.name"></span><span class="font-normal text-slate-600" x-show="t.teeth.length" x-text="` · tooth ${t.teeth.join(', ')}`"></span></p><p class="hint"><span x-text="`${t.sessions.length} of ${t.sessions_planned} sessions done`"></span><span x-show="t.billed"> · invoiced</span></p></div>
                    <div class="flex flex-wrap gap-1.5" role="group" aria-label="Status">@foreach ($config['statuses'] as $s)<button type="button" class="chip min-h-9! py-1" :class="t.status === '{{ $s['value'] }}' && 'chip-on'" :disabled="busy > 0" @click="t.status !== '{{ $s['value'] }}' && patchTreatment(t, { status: '{{ $s['value'] }}' })">{{ $s['label'] }}</button>@endforeach</div></div>
                <div class="grid grid-cols-2 gap-3 lg:grid-cols-5">
                    <label><span class="label">Treatment date</span><input type="date" class="input input-sm" :value="t.treatment_date" @change="patchTreatment(t, { treatment_date: $event.target.value || null })"></label>
                    <label><span class="label">Charges (₹)</span><input type="number" min="0" step="0.01" class="input input-sm" :value="t.charges" :disabled="t.billed" @change="patchTreatment(t, { charges: $event.target.value })"></label>
                    <label><span class="label">Next session</span><input type="date" class="input input-sm" :value="t.next_session_date" :disabled="['completed', 'cancelled'].includes(t.status)" @change="patchTreatment(t, { next_session_date: $event.target.value || null })"></label>
                    <label><span class="label">Follow-up date</span><input type="date" class="input input-sm" :value="t.follow_up_date" :disabled="t.status === 'cancelled'" @change="patchTreatment(t, { follow_up_date: $event.target.value || null })"></label>
                    <label><span class="label">Sessions planned</span><input type="number" min="1" max="100" class="input input-sm" :value="t.sessions_planned" @change="patchTreatment(t, { sessions_planned: $event.target.value })"></label>
                    <label class="col-span-2 lg:col-span-4"><span class="label">Description</span><input class="input input-sm" maxlength="1000" :value="t.description" @change="patchTreatment(t, { description: $event.target.value })"></label>
                    <div class="flex items-end"><button type="button" class="btn btn-secondary btn-sm w-full" :disabled="['completed', 'cancelled'].includes(t.status)" @click="openSession(t)">Record session</button></div></div>
                <ul class="mt-3 space-y-1 text-[13px] text-slate-600" x-show="t.sessions.length"><template x-for="s in t.sessions" :key="s.number"><li><span class="font-medium" x-text="`Session ${s.number}, ${s.date}`"></span><span x-show="s.notes" x-text="`: ${s.notes}`"></span></li></template></ul>
            </div></template>
        </section>
        <section class="card p-5"><label class="label" for="treatment-plan">Treatment plan and next steps</label><textarea id="treatment-plan" rows="2" class="input" maxlength="3000" :disabled="!state.draft" x-model="details.treatment_plan" @input="saveDetails()" placeholder="For example: crown on 16 after root canal, review in one week"></textarea><p class="hint mt-1">Printed on the prescription</p></section>
        </div>
        <section class="card min-[1360px]:sticky min-[1360px]:top-20"><div class="card-head"><h2>Add treatment</h2><span class="hint" x-text="selected.length ? `Tooth ${teethLabel}` : 'No tooth selected'"></span></div>
            <p class="hint px-4 pt-3" x-show="!state.draft">This consultation is completed. Start a new consultation to add treatments.</p>
            <div class="p-4" x-show="state.draft"><p class="mb-3 text-[13px]"><button type="button" class="link" @click="tab = 'chart'">Choose teeth on the chart</button></p>
                <p class="label">Add as</p><div class="mb-3 flex flex-wrap gap-2">@foreach (['recommended' => 'Recommended', 'planned' => 'Planned', 'in_progress' => 'In progress', 'completed' => 'Completed'] as $key => $label)<button type="button" class="chip" :class="treatmentStatus === '{{ $key }}' && 'chip-on'" @click="treatmentStatus = '{{ $key }}'">{{ $label }}</button>@endforeach</div>
                <label class="mb-3 block"><span class="label">Treatment date</span><input type="date" class="input" x-model="treatmentDate"></label>
                <input type="search" class="input mb-3" x-model="treatmentTerm" placeholder="Search treatments" aria-label="Search treatments">
                <div class="max-h-[24rem] space-y-1.5 overflow-y-auto"><template x-for="[group, list] in grouped(cfg.treatments, treatmentTerm)" :key="group"><div class="space-y-1.5"><p class="label pt-1" x-text="group"></p><template x-for="t in list" :key="t.id"><button type="button" class="chip w-full justify-between" :disabled="busy > 0" @click="addTreatment(t)"><span x-text="t.name"></span><span class="font-normal tabular-nums" x-text="money(t.price) + (t.per_tooth ? ' / tooth' : '')"></span></button></template></div></template></div>
                @can('treatments.add')<button type="button" class="link mt-3 text-[13px]" data-open="quick-treatments" @click="$dispatch('quick-name', { library: 'treatments', name: treatmentTerm })" @library-added.window="treatmentAdded($event.detail)">Add a treatment that is not listed</button>@endcan</div>
        </section>
        <dialog x-ref="session" aria-labelledby="session-title"><form method="dialog" class="space-y-4 p-5" @submit.prevent="saveSession()"><h2 id="session-title">Record session<span x-text="session ? `: ${session.treatment.name}` : ''"></span></h2><template x-if="session"><div class="space-y-4"><div class="grid grid-cols-2 gap-3"><label><span class="label">Done on</span><input type="date" class="input" x-model="session.performed_on" :max="cfg.today" required></label><label><span class="label">Next session</span><input type="date" class="input" x-model="session.next_session_date" :min="session.performed_on"></label></div><label class="block"><span class="label">What was done</span><textarea class="input" rows="3" maxlength="1000" x-model="session.notes"></textarea></label></div></template><div class="flex gap-2"><button class="btn btn-primary">Save session</button><button type="button" class="btn btn-secondary" data-close>Cancel</button></div></form></dialog>
    </div>
    <div x-show="tab === 'treatment'" x-cloak><div class="mt-5 flex justify-end"><button type="button" class="btn btn-primary" @click="tab = 'prescription'; window.scrollTo({ top: 0 })">Next: prescription</button></div></div>

    {{-- Prescription --}}
    <div x-show="tab === 'prescription'" x-cloak class="space-y-4">
        <template x-for="p in state.prescriptions" :key="p.id"><section class="card"><div class="card-head"><div><h2><span x-text="p.number"></span> <span class="badge" :class="p.status === 'Approved' ? 'tone-green' : 'tone-gray'" x-text="p.status"></span></h2><p class="hint" x-text="`Approved ${p.approved_at}${p.reason ? ' · Revision: ' + p.reason : ''}`"></p></div>
            <div class="flex gap-2"><a class="btn btn-primary" target="_blank" :href="p.pdf"><x-icon name="print"/>Print</a><a class="btn btn-secondary" :href="p.pdf + '?download=1'">Download PDF</a><button type="button" class="btn btn-secondary" x-show="p.status === 'Approved' && !state.prescription" @click="$refs.revise.showModal(); $refs.reviseForm.action = `/prescriptions/${p.id}/revise`">Revise</button></div></div>
            <ol class="list-decimal space-y-1 p-5 pl-10 text-sm"><template x-for="(item, i) in p.items" :key="i"><li><span class="font-medium" x-text="item.label"></span><span class="text-slate-600" x-text="': ' + [item.dosage, item.frequency, item.duration, cfg.foodTimings.find((f) => f.value === item.food_timing)?.label, item.instructions].filter(Boolean).join(', ')"></span></li></template></ol></section></template>
        <div x-show="canPrescribe" class="grid items-start gap-4 min-[1360px]:grid-cols-[minmax(0,1fr)_20rem]">
            <section class="card"><div class="card-head"><h2 x-text="state.draft ? 'Prescription' : `Revision ${state.prescription?.number ?? ''} (not yet approved)`"></h2>
                @if ($config['templates']->isNotEmpty())<select class="input w-64" @change="applyTemplate($event)" aria-label="Use a template"><option value="">Use a template…</option>@foreach ($config['templates'] as $template)<option value="{{ $template->id }}">{{ $template->name }}</option>@endforeach</select>@else<a class="link text-sm" href="{{ route('templates.index') }}">Create templates</a>@endif</div>
                <div class="space-y-3 p-5">
                    <div x-show="state.warnings.length" role="alert" class="rounded-lg border border-red-300 bg-red-50 p-4 text-sm text-red-900"><p class="flex items-center gap-2 font-semibold"><x-icon name="alert"/>Check allergies</p><template x-for="w in state.warnings" :key="w"><p class="mt-1" x-text="w"></p></template><label class="mt-3 flex items-center gap-2 font-medium"><input type="checkbox" class="size-4.5 accent-red-700" x-model="acknowledged" @change="changed()">I have reviewed this and still want to prescribe it</label></div>
                    <p class="hint" x-show="!items.length">No medicines selected. Pick from the list.</p>
                    <template x-for="(item, index) in items" :key="item.medicine_id"><x-rx-item/></template>
                    <div class="border-t border-slate-100 pt-4"><p class="label">Clinical advice</p><div class="mb-2 flex flex-wrap gap-2">@foreach ($config['options']['advice'] ?? [] as $option)<button type="button" class="chip" :class="has(advice, @js($option)) && 'chip-on'" @click="append(null, 'advice', @js($option)); changed()">{{ $option }}</button>@endforeach</div><textarea class="input" rows="3" x-model="advice" @input="changed()" aria-label="Clinical advice"></textarea></div>
                    <label class="block"><span class="label">Special instructions</span><textarea class="input" rows="2" x-model="special" @input="changed()"></textarea></label></div></section>
            <section class="card p-4 min-[1360px]:sticky min-[1360px]:top-20"><h2 class="mb-3">Medicines</h2><x-medicine-picker/></section></div>
        <p class="card p-5 text-sm text-slate-600" x-show="!canPrescribe && !state.prescriptions.length">No prescription was issued at this consultation.</p>
        <div x-show="!state.draft && state.prescription" class="card flex flex-wrap items-center gap-4 p-5"><form method="post" :action="`/prescriptions/${state.prescription?.id}/approve`" class="flex flex-wrap items-center gap-4" @submit="approveRevision($event)">@csrf<label class="tick"><input type="checkbox" name="reviewed" value="1" required>I have reviewed and approve this revised prescription</label><button class="btn btn-primary">Approve revision</button></form><form method="post" :action="`/prescriptions/${state.prescription?.id}`" data-confirm="Discard this revision?">@csrf @method('delete')<button class="btn btn-danger">Discard</button></form></div>
        <dialog x-ref="revise" aria-labelledby="revise-title"><form method="post" x-ref="reviseForm" class="space-y-4 p-5">@csrf<h2 id="revise-title">Revise prescription</h2><p class="text-sm text-slate-600">The approved version stays on record. A copy opens for changes.</p><x-field name="reason" label="Reason for the change" required maxlength="200"/><div class="flex gap-2"><button class="btn btn-primary">Start revision</button><button type="button" class="btn btn-secondary" data-close>Cancel</button></div></form></dialog>
    </div>
    <div x-show="tab === 'prescription'" x-cloak><div class="mt-5 flex justify-end"><button type="button" class="btn btn-primary" @click="tab = 'finish'; window.scrollTo({ top: 0 })">Next: save & print</button></div></div>

    {{-- Review, save and print --}}
    <div x-show="tab === 'finish'" x-cloak class="grid items-start gap-4 xl:grid-cols-[minmax(0,1fr)_24rem]">
        <section class="paper p-6 text-sm shadow-sm" aria-label="Prescription preview">
            <div class="flex items-start justify-between gap-4 border-b-2 border-[#0d6a6f] pb-3"><div><p class="font-display text-lg leading-tight font-semibold text-[#0d6a6f]">{{ \App\Models\Setting::get('clinic_name') }}</p><p class="text-xs text-[#5a7174]">{{ \App\Models\Setting::get('clinic_address') }}</p><p class="text-xs text-[#5a7174]">{{ \App\Models\Setting::get('clinic_phone') }}</p></div><div class="text-right"><p class="font-semibold">{{ $consultation->doctor->name }}</p><p class="text-xs text-[#5a7174]">{{ $consultation->doctor->qualifications }}</p>@if ($consultation->doctor->registration_number)<p class="text-xs text-[#5a7174]">Reg. No. {{ $consultation->doctor->registration_number }}</p>@endif</div></div>
            <div class="flex flex-wrap justify-between gap-2 border-b border-[#d2dddd] py-2.5"><p><strong>{{ $patient->name }}</strong> · {{ $patient->ageGender() }}</p><p class="text-[#5a7174]"><span class="code">{{ $patient->patient_code }}</span> · {{ $consultation->created_at->format('d M Y') }}</p></div>
            @if ($allergies = $history?->allergyNames()->implode(', '))<p class="mt-3 font-semibold text-[#b0281f]">Allergies: {{ $allergies }}</p>@endif
            <dl class="mt-3 grid grid-cols-[6.5rem_1fr] gap-x-3 gap-y-1.5 [&_dt]:text-[#5a7174]">
                <dt>Complaint</dt><dd class="whitespace-pre-line" x-text="details.complaint || '–'"></dd>
                <dt>Diagnosis</dt><dd class="font-medium" x-text="state.diagnosisText || 'None selected'"></dd>
                <dt>Treatment</dt><dd><template x-for="t in state.treatments.filter((t) => t.current && t.status !== 'cancelled')" :key="t.id"><span class="block" x-text="`${t.name}${t.teeth.length ? ` (tooth ${t.teeth.join(', ')})` : ''}: ${t.status_label.toLowerCase()}`"></span></template><span x-show="!state.treatments.some((t) => t.current && t.status !== 'cancelled')">–</span></dd>
                <template x-if="details.treatment_plan"><dt>Plan</dt></template><template x-if="details.treatment_plan"><dd class="whitespace-pre-line" x-text="details.treatment_plan"></dd></template>
            </dl>
            <p class="mt-4 font-serif text-3xl leading-none text-[#0d6a6f]" aria-hidden="true">℞</p>
            <ol class="mt-2 list-decimal space-y-1.5 pl-5"><template x-for="item in printed" :key="item.medicine_id"><li><span class="font-semibold" x-text="item.label"></span><span class="block text-[#5a7174]" x-text="[item.dosage, item.frequency, item.duration, cfg.foodTimings.find((f) => f.value === item.food_timing)?.label, item.instructions].filter(Boolean).join(' · ') || 'Dose not chosen'"></span></li></template></ol>
            <p x-show="!printed.length" class="mt-2 text-[#5a7174]">No medicines.</p>
            <p class="mt-3 whitespace-pre-line" x-show="state.draft && advice" x-text="advice"></p><p class="mt-1 whitespace-pre-line" x-show="state.draft && special" x-text="special"></p>
            <p class="mt-3 whitespace-pre-line" x-show="!state.draft && state.prescriptions[0]?.clinical_advice" x-text="state.prescriptions[0]?.clinical_advice"></p><p class="mt-1 whitespace-pre-line" x-show="!state.draft && state.prescriptions[0]?.special_instructions" x-text="state.prescriptions[0]?.special_instructions"></p>
            <p class="mt-3" x-show="details.follow_up_date">Next visit: <strong x-text="date(details.follow_up_date)"></strong></p>
            <p class="mt-6 text-xs text-[#5a7174]" x-show="state.draft">Preview. Not valid until you approve it.</p>
        </section>
        <div class="space-y-4">
            <section class="card" x-show="state.draft"><div class="card-head"><h2>Next visit due</h2><p class="hint">Printed on the prescription</p></div><div class="space-y-4 p-5"><div class="flex flex-wrap gap-2">@foreach ([3 => '3 days', 7 => '1 week', 14 => '2 weeks', 30 => '1 month', 90 => '3 months', 180 => '6 months'] as $days => $label)<button type="button" class="chip" @click="followUp({{ $days }})">{{ $label }}</button>@endforeach<button type="button" class="chip" @click="followUp(null)">None needed</button></div>
                <div class="grid gap-3 sm:grid-cols-2"><label><span class="label">Date</span><input type="date" class="input" x-model="details.follow_up_date" min="{{ today()->addDay()->toDateString() }}" @change="saveDetails()"></label><label><span class="label">Reason</span><input class="input" maxlength="200" x-model="details.follow_up_reason" @input="saveDetails()"></label></div></div></section>
            <section class="card p-5" x-show="state.draft"><div x-show="state.warnings.length && !acknowledged" class="mb-4 rounded-lg border border-red-300 bg-red-50 p-3 text-sm text-red-900">An allergy warning needs your review on the <button type="button" class="link" @click="tab = 'prescription'">Prescription</button> tab.</div>
                <p class="mb-3 flex justify-between text-sm"><span class="text-slate-600">Treatment not yet billed</span><strong class="tabular-nums" x-text="money(openTotal)"></strong></p><label class="tick"><input type="checkbox" x-model="reviewed">I have reviewed and approve the diagnosis, treatment and prescription</label><button type="button" class="btn btn-primary mt-4 w-full" :disabled="!reviewed || busy > 0" @click="complete()">Save visit</button><p class="hint mt-2">After this the consultation is locked. Corrections are added as addenda or prescription revisions.</p></section>
            <section class="card p-5" x-show="!state.draft"><h2>Visit saved</h2><p class="mt-1 text-sm text-slate-600"><span x-show="details.follow_up_date" x-text="`Follow-up on ${date(details.follow_up_date)}.`"></span></p>
                <div class="mt-4 flex flex-wrap gap-2"><template x-if="state.prescriptions[0]"><a class="btn btn-primary" target="_blank" :href="state.prescriptions[0].pdf"><x-icon name="print"/>Print prescription</a></template><template x-if="state.prescriptions[0]"><a class="btn btn-secondary" :href="state.prescriptions[0].pdf + '?download=1'">Download PDF</a></template><a class="btn btn-secondary" :class="openTotal > 0 && 'border-amber-300!'" href="{{ route('invoices.create', [$patient, 'visit' => $consultation->visit_id]) }}" x-text="openTotal > 0 ? `Bill ${money(openTotal)}` : 'Billing'">Billing</a>@foreach ($consultation->visit->invoices as $invoice)<a class="btn btn-secondary" target="_blank" href="{{ route('invoices.pdf', $invoice) }}">Print bill</a>@endforeach<button type="button" class="btn btn-primary" @click="tab = 'followup'">Next: follow-up</button></div></section>
            <section class="card" x-show="!state.draft"><div class="card-head"><h2>Addenda</h2></div>@foreach ($consultation->addenda as $note)<div class="border-b border-slate-100 px-5 py-3 text-sm"><p class="whitespace-pre-line">{{ $note->body }}</p><p class="hint">{{ $note->recorder->name }}, {{ $note->created_at->format('d M Y, h:i A') }}</p></div>@endforeach
                <form method="post" action="{{ route('consultations.addenda', $consultation) }}" class="space-y-3 p-5">@csrf<x-field name="body" label="Add a correction or note" type="textarea" required maxlength="5000"/><button class="btn btn-secondary">Add addendum</button></form></section>
        </div>
    </div>

    {{-- Follow-up --}}
    <div x-show="tab === 'followup'" x-cloak class="rise space-y-4">
        <p class="card p-5 text-sm text-slate-600" x-show="state.draft">Save the visit first, then book the next one. <button type="button" class="link" @click="tab = 'finish'">Go to Save & print</button></p>
        @unless ($consultation->isDraft())
            @php($due = $consultation->followUp)@php($booked = $due?->appointment ?? $appointments->first(fn ($a) => $a->created_at->gte($consultation->completed_at)))
            @if ($booked)<section class="card p-5"><h2>Next visit booked</h2><p class="mt-1 text-sm"><strong>{{ $booked->starts_at->format('l, d F Y, h:i A') }}</strong>{{ $booked->treatment ? ' · '.$booked->treatment->name : '' }} <a class="link ml-2" href="{{ route('appointments.show', $booked) }}">Open</a></p></section>
            @else
            <div x-data="{ book: {{ $errors->any() ? 'true' : 'null' }} }" class="space-y-4">
                <div><h2 class="mb-1 text-lg">Book the next visit now?</h2>@if ($due)<p class="hint mb-3">Due {{ $due->due_date->format('d M Y') }}: {{ $due->reason }}. If you do not book, it stays on the follow-up list.</p>@endif
                <div class="grid gap-3 sm:grid-cols-2"><button type="button" class="decision" :class="book === true && 'decision-on'" @click="book = true"><span class="avatar"><x-icon name="calendar"/></span><span><span class="block font-semibold text-slate-900">Yes, book it</span><span class="hint">Choose a free time</span></span></button><button type="button" class="decision" :class="book === false && 'decision-on'" @click="book = false"><span class="avatar">✓</span><span><span class="block font-semibold text-slate-900">No, finish here</span><span class="hint">The visit is already saved</span></span></button></div></div>
                <form x-show="book" method="post" action="{{ route('appointments.store') }}" class="card space-y-4 p-5" x-data="appointmentForm('{{ route('appointments.slots') }}', { date: @js(old('date', $due?->due_date->isFuture() ? $due->due_date->toDateString() : today()->addDay()->toDateString())), time: @js(old('time', '')), duration: {{ (int) old('duration', $booking['slotMinutes']) }}, except: null })">@csrf
                    <input type="hidden" name="patient_id" value="{{ $patient->id }}"><input type="hidden" name="consultation" value="{{ $consultation->id }}"><input type="hidden" name="type" value="follow_up">@if ($due)<input type="hidden" name="follow_up_id" value="{{ $due->id }}">@endif
                    <div class="grid gap-4 sm:grid-cols-3"><div><label class="label" for="next-date">Date</label><input id="next-date" type="date" name="date" class="input" x-model="date" min="{{ today()->toDateString() }}" required></div>
                        <div><label class="label" for="next-treatment">Treatment</label><select id="next-treatment" name="treatment_id" class="input" data-treatments @change="treatment($event)"><option value="">Consultation only</option>@foreach ($booking['treatments'] as $t)<option value="{{ $t->id }}" data-minutes="{{ $t->duration_minutes }}">{{ $t->name }}</option>@endforeach</select>@can('treatments.add')<button type="button" class="link mt-1 text-[13px]" data-open="quick-treatments">Add new treatment</button>@endcan</div>
                        <div><label class="label" for="next-duration">Length</label><select id="next-duration" name="duration" class="input" x-model.number="duration">@foreach (collect([15, 20, 30, 45, 60, 90, 120, 180, $booking['slotMinutes'], ...$booking['treatments']->pluck('duration_minutes')])->unique()->sort() as $m)<option value="{{ $m }}">{{ $m }} minutes</option>@endforeach</select></div></div>
                    <div><p class="label">Time</p><input type="hidden" name="time" :value="time"><p x-show="loading" class="hint">Loading times…</p><p x-show="error" class="text-sm text-red-700" x-text="error"></p><p x-show="!loading && !error && !slots.length" class="hint">The clinic is closed on this day. Choose another date.</p>
                        <div class="grid grid-cols-3 gap-2 sm:grid-cols-6"><template x-for="slot in slots" :key="slot.time"><button type="button" class="chip justify-center tabular-nums disabled:line-through" :class="time === slot.time && 'chip-on'" :disabled="!slot.free" @click="time = slot.time" x-text="label(slot.time)"></button></template></div></div>
                    <div><label class="label" for="next-reason">Reason</label><input id="next-reason" name="complaint" class="input" maxlength="250" value="{{ old('complaint', $due?->reason) }}"></div>
                    <button class="btn btn-primary" :disabled="!time">Book next visit</button>
                </form>
            </div>
            @endif
            <section class="card flex flex-wrap items-center gap-2 p-5"><p class="mr-auto text-sm text-slate-600">This visit is saved and locked.</p><a class="btn btn-primary" href="{{ route('home') }}">Next patient</a><a class="btn btn-secondary" href="{{ route('visits.create') }}">Start a new visit</a><a class="btn btn-secondary" href="{{ route('patients.show', $patient) }}">Open patient file</a><a class="btn btn-secondary" href="{{ route('appointments.index', $booked ? ['date' => $booked->starts_at->toDateString()] : []) }}">Open calendar</a></section>
        @endunless
    </div>

    {{-- History --}}
    <div x-show="tab === 'history'" x-cloak class="grid items-start gap-4 lg:grid-cols-2">
        <section class="card"><div class="card-head"><h2>Previous consultations</h2><a class="link text-sm" href="{{ route('patients.timeline', $patient) }}">Full history</a></div>
            @forelse ($past as $c)<details class="border-b border-slate-100 px-5 py-3 text-sm last:border-0"><summary><span class="font-medium">{{ $c->created_at->format('d M Y') }}</span> · {{ $c->diagnoses->pluck('name')->unique()->implode(', ') ?: ($c->complaint ?: 'No diagnosis recorded') }}</summary><div class="mt-2 space-y-1 text-slate-600"><p>Complaint: {{ $c->complaint ?: '–' }}</p><p>Findings: {{ $c->findings ?: '–' }}</p>@if ($c->notes)<p>Notes: {{ $c->notes }}</p>@endif<p>Diagnosis: {{ $c->diagnoses->map(fn ($d) => $d->name.($d->tooth_number ? " ({$d->tooth_number})" : ''))->implode(', ') ?: '–' }}</p>@foreach ($c->prescriptions as $p)<p>Medicines: {{ $p->items->map(fn ($i) => trim("{$i->name} {$i->strength}"))->implode(', ') ?: 'none' }} · <a class="link" target="_blank" href="{{ route('prescriptions.pdf', $p) }}">Reprint</a></p>@endforeach<a class="link" href="{{ route('consultations.show', $c) }}">Open consultation</a></div></details>
            @empty <x-empty>This is the first consultation.</x-empty> @endforelse</section>
        <div class="space-y-4">
            <section class="card"><div class="card-head"><h2>Medical history</h2></div><dl class="grid grid-cols-[9rem_1fr] gap-x-4 gap-y-2 p-5 text-sm">@foreach (['Conditions' => $history?->conditionNames()->implode(', '), 'Allergies' => $history?->allergyNames()->implode(', '), 'Reaction notes' => $history?->allergy_notes, 'Tooth sensitivity' => $history?->sensitivities, 'Sensitivity details' => $history?->sensitivity_notes, 'Current medicines' => $history?->current_medicines, 'Medical history' => $history?->previous_medical_history, 'Dental history' => $history?->previous_dental_history, 'Notes' => $history?->notes] as $label => $value)<dt class="text-slate-500">{{ $label }}</dt><dd class="whitespace-pre-line">{{ $value ?: 'None recorded' }}</dd>@endforeach</dl></section>
            <section class="card"><div class="card-head"><h2>Upcoming appointments</h2></div>@forelse ($appointments as $a)<p class="border-b border-slate-100 px-5 py-3 text-sm last:border-0">{{ $a->starts_at->format('d M Y, h:i A') }}{{ $a->treatment ? ' · '.$a->treatment->name : '' }} <x-badge :status="$a->status"/></p>@empty <x-empty>None booked.</x-empty> @endforelse</section>
            <section class="card"><div class="card-head"><h2>Payment history</h2><p class="text-sm">Outstanding: <strong>@money($patient->outstandingBalance())</strong></p></div>@include('billing.table', ['showPatient' => false])</section>
        </div>
    </div>
</div></div>
</div>
<x-quick-add library="medicines"/>@can('treatments.add')<x-quick-add library="treatments"/>@endcan
</x-layout>
