<x-layout title="Follow-ups">
    <x-page-head eyebrow="Recall" title="Follow-ups"/>
    <section class="card">
        <nav class="flex overflow-x-auto border-b border-slate-100 px-2">@foreach ($tabs as $key => $label)<a href="{{ route('follow-ups.index', ['tab' => $key]) }}" class="tab {{ $tab === $key ? 'tab-on' : '' }}" @if ($tab === $key) aria-current="page" @endif>{{ $label }}<span class="badge {{ $key === 'overdue' && $counts[$key] ? 'tone-red' : 'tone-gray' }}">{{ $counts[$key] }}</span></a>@endforeach</nav>
        @if ($sessions)
            @if ($sessions->isEmpty()) <x-empty>No open treatments.</x-empty> @else
            <div class="overflow-x-auto"><table class="table"><thead><tr><th>Next session</th><th>Patient</th><th>Mobile</th><th>Treatment</th><th>Sessions</th><th>Status</th><th></th></tr></thead><tbody>
                @foreach ($sessions as $t)<tr><td class="{{ $t->next_session_date?->lt(today()) ? 'font-medium text-red-700' : '' }}">{{ $t->next_session_date?->format('d M Y') ?? 'Not scheduled' }}</td><td><a class="link" href="{{ route('patients.show', $t->patient) }}">{{ $t->patient->name }}</a></td><td><x-phone :patient="$t->patient"/></td><td>{{ $t->name }}{{ $t->teethLabel() ? ' (tooth '.$t->teethLabel().')' : '' }}</td><td>{{ $t->sessions_count }} of {{ $t->sessions_planned }}</td><td><x-badge :status="$t->status"/></td><td class="text-right"><a class="btn btn-secondary btn-sm" href="{{ route('appointments.create', array_filter(['patient' => $t->patient_id, 'date' => $t->next_session_date?->gte(today()) ? $t->next_session_date->toDateString() : null])) }}">Book</a></td></tr>@endforeach
            </tbody></table></div><div class="px-5 py-3">{{ $sessions->links() }}</div>@endif
        @elseif ($followUps->isEmpty()) <x-empty>Nothing here.</x-empty>
        @else
            @foreach ($followUps as $f)
                <div class="flex flex-wrap items-center gap-x-5 gap-y-2 border-b border-slate-100 px-5 py-3.5 text-sm last:border-0">
                    <span class="w-24 font-semibold {{ $tab === 'overdue' ? 'text-red-700' : '' }}">{{ $f->due_date->format('d M Y') }}</span>
                    <div class="min-w-52 flex-1"><a class="link" href="{{ route('patients.show', $f->patient) }}">{{ $f->patient->name }}</a> <x-phone :patient="$f->patient"/><p class="hint">{{ $f->reason }}@if ($log = $f->contactLogs->first()) · Last contact {{ $log->created_at->format('d M, h:i A') }}: {{ $log->outcome }}@endif</p></div>
                    @if ($f->appointment)<x-badge tone="blue">Booked {{ $f->appointment->starts_at->format('d M, h:i A') }}</x-badge>@else<x-badge :status="$f->status"/>@endif
                    <div class="flex gap-2"><button type="button" class="btn btn-secondary btn-sm" data-open="contact-{{ $f->id }}">Contact</button>@unless ($f->appointment)<a class="btn btn-primary btn-sm" href="{{ route('appointments.create', ['follow_up' => $f->id]) }}">Book</a>@endunless<button type="button" class="btn btn-secondary btn-sm" data-open="close-{{ $f->id }}">Update</button></div>
                </div>
                <x-modal id="contact-{{ $f->id }}" title="Contact {{ $f->patient->name }}"><div class="space-y-5 text-sm">
                    @if ($f->patient->mobile)<p><a class="btn btn-secondary" href="tel:{{ $f->patient->mobile }}">Call {{ $f->patient->mobile }}</a></p>@endif
                    @php($consented = $f->patient->hasConsent(\App\Enums\ConsentPurpose::Whatsapp))
                    @if (! $f->patient->mobile)<p class="rounded-lg bg-amber-50 p-3 text-amber-900">No mobile number is recorded. Add it under Edit details on the patient's profile.</p>
                    @elseif (! $consented)<p class="rounded-lg bg-amber-50 p-3 text-amber-900">This patient has not agreed to WhatsApp reminders. Record consent on their profile to message them.</p>
                    @else @foreach ($templates as $template)
                        @php($message = $whatsApp->render($template, $f->patient, $f))
                        <div class="rounded-lg border border-slate-200 p-3"><p class="font-medium">{{ $template->name }}</p><p class="my-2 text-slate-600">{{ $message }}</p><div class="flex flex-wrap gap-2"><a class="btn btn-primary btn-sm" target="_blank" rel="noopener" href="{{ $whatsApp->chatLink($f->patient, $message) }}">Open in WhatsApp</a>
                            @if ($whatsApp->isConfigured() && $template->provider_template)<form method="post" action="{{ route('follow-ups.whatsapp', $f) }}">@csrf<input type="hidden" name="template_id" value="{{ $template->id }}"><button class="btn btn-secondary btn-sm">Send automatically</button></form>@endif</div></div>
                    @endforeach @endif
                    <form method="post" action="{{ route('follow-ups.contact', $f) }}" class="space-y-3 border-t border-slate-100 pt-4">@csrf<p class="font-medium">Record what happened</p><div class="flex gap-2"><label class="tick flex-1"><input type="radio" name="channel" value="call" checked>Phone call</label><label class="tick flex-1"><input type="radio" name="channel" value="whatsapp_manual">WhatsApp</label></div><select name="outcome" class="input" aria-label="Outcome">@foreach ($outcomes as $o)<option>{{ $o }}</option>@endforeach</select><button class="btn btn-primary w-full">Save contact</button></form>
                </div></x-modal>
                <x-modal id="close-{{ $f->id }}" title="Update follow-up"><div class="space-y-4"><form method="post" action="{{ route('follow-ups.update', $f) }}" class="flex items-end gap-2">@csrf @method('put')<input type="hidden" name="status" value="pending"><div class="flex-1"><label class="label" for="due-{{ $f->id }}">Move to</label><input id="due-{{ $f->id }}" class="input" type="date" name="due_date" min="{{ today()->toDateString() }}" required></div><button class="btn btn-secondary">Move</button></form>
                    <div class="flex gap-2 border-t border-slate-100 pt-4">@foreach (['completed' => 'Mark completed', 'cancelled' => 'No longer needed'] as $status => $label)<form method="post" action="{{ route('follow-ups.update', $f) }}" class="flex-1">@csrf @method('put')<input type="hidden" name="status" value="{{ $status }}"><button class="btn btn-secondary w-full">{{ $label }}</button></form>@endforeach</div></div></x-modal>
            @endforeach
            @if ($followUps->hasPages())<div class="px-5 py-3">{{ $followUps->links() }}</div>@endif
        @endif
    </section>
</x-layout>
