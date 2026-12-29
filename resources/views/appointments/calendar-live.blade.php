@if ($view === 'day')
    @php($list = $byDay->get($date->toDateString(), collect()))
    <div class="grid items-start gap-5 xl:grid-cols-[1fr_20rem]">
        <section class="card"><div class="card-head"><h2>Appointments</h2><p class="hint">{{ $list->whereNotIn('status', [\App\Enums\AppointmentStatus::Cancelled])->count() }} booked</p></div>
            @forelse ($list as $a)
                <div class="flex flex-wrap items-center gap-x-4 gap-y-2 border-b border-slate-100 px-5 py-3.5 last:border-0 {{ $a->status->value === 'cancelled' ? 'opacity-60' : '' }}">
                    <span class="h-10 w-1.5 rounded-full" style="background: {{ $a->treatment?->color ?? '#94a3b8' }}"></span>
                    <span class="w-40 text-sm font-semibold tabular-nums">{{ $a->starts_at->format('h:i') }} – {{ $a->ends_at->format('h:i A') }}</span>
                    <div class="min-w-48 flex-1 text-sm"><a class="link" href="{{ route('patients.show', $a->patient) }}">{{ $a->patient->name }}</a> <span class="text-slate-500">{{ $a->patient->mobile }}</span><p class="hint">{{ collect([$a->treatment?->name, $a->complaint, $a->cancel_reason])->filter()->implode(' · ') ?: 'Consultation' }}</p></div>
                    <x-badge :status="$a->type"/><x-badge :status="$a->status"/>
                    @if ($a->status->value === 'booked')<div class="flex gap-2">@if ($a->starts_at->isToday())<form method="post" action="{{ route('appointments.check-in', $a) }}">@csrf<button class="btn btn-primary btn-sm">Check in</button></form>@endif<a class="btn btn-secondary btn-sm" href="{{ route('appointments.edit', $a) }}">Change</a></div>@endif
                </div>
            @empty <x-empty>No appointments on this day.</x-empty> @endforelse
        </section>
        <section class="card"><div class="card-head"><h2>Free times</h2></div><div class="p-4">
            @if (! $slots)<p class="hint">The clinic is closed on this day.</p>
            @elseif (! collect($slots)->contains('free', true))<p class="hint">No free times left.</p>
            @else<div class="grid grid-cols-3 gap-2">@foreach ($slots as $slot)@if ($slot['free'])<a class="chip justify-center tabular-nums" href="{{ route('appointments.create', ['date' => $date->toDateString(), 'time' => $slot['time']]) }}">{{ \Illuminate\Support\Carbon::parse($slot['time'])->format('g:i A') }}</a>@endif @endforeach</div>@endif
        </div></section>
    </div>
@else
    <div class="card overflow-x-auto"><div class="grid min-w-[56rem] grid-cols-7">
        @if ($view === 'month')@foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $name)<div class="border-b border-slate-200 bg-slate-50 px-3 py-2 text-[13px] font-medium text-slate-600">{{ $name }}</div>@endforeach @endif
        @foreach ($days as $day)
            @php($list = $byDay->get($day->toDateString(), collect())->where('status', '!=', \App\Enums\AppointmentStatus::Cancelled))
            <div class="border-r border-b border-slate-100 p-1.5 {{ $view === 'week' ? 'min-h-[28rem]' : 'min-h-30' }} {{ $view === 'month' && $day->month !== $date->month ? 'bg-slate-50' : '' }}">
                <div class="mb-1 flex items-center justify-between">
                    <a href="{{ route('appointments.index', ['view' => 'day', 'date' => $day->toDateString()]) }}" class="rounded-md px-1.5 py-0.5 text-sm font-semibold hover:bg-slate-100 {{ $day->isToday() ? 'bg-brand-600 text-white hover:bg-brand-700' : '' }}">{{ $view === 'week' ? $day->format('D d') : $day->day }}</a>
                    @if ($day->gte(today()))<a class="rounded-md px-2 text-slate-400 hover:bg-slate-100 hover:text-brand-700" href="{{ route('appointments.create', ['date' => $day->toDateString()]) }}" aria-label="Book on {{ $day->format('d M') }}">+</a>@endif
                </div>
                @foreach ($view === 'month' ? $list->take(3) : $list as $a)
                    <a href="{{ $a->status->value === 'booked' ? route('appointments.edit', $a) : route('patients.show', $a->patient) }}" class="mb-1 block truncate rounded-md border-l-4 bg-slate-100 px-1.5 py-1 text-xs hover:bg-slate-200" style="border-color: {{ $a->treatment?->color ?? '#94a3b8' }}" title="{{ $a->starts_at->format('h:i A') }} {{ $a->patient->name }} · {{ $a->treatment?->name ?? $a->type->label() }} · {{ $a->status->label() }}">
                        <span class="font-semibold tabular-nums">{{ $a->starts_at->format('g:i') }}</span> {{ $a->patient->name }}@if ($view === 'week')<span class="block truncate text-slate-600">{{ $a->treatment?->name ?? $a->type->label() }}</span>@endif</a>
                @endforeach
                @if ($view === 'month' && $list->count() > 3)<a class="link px-1.5 text-xs" href="{{ route('appointments.index', ['view' => 'day', 'date' => $day->toDateString()]) }}">{{ $list->count() - 3 }} more</a>@endif
            </div>
        @endforeach
    </div></div>
@endif
