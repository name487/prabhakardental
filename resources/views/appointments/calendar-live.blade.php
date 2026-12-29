@php
    use App\Enums\AppointmentStatus;
    $shown = $byDay->toBase()->only(collect($days)->filter(fn ($day) => $view !== 'month' || $day->month === $date->month)->map->toDateString()->all());
    $all = $shown->flatten(1);
    $off = [AppointmentStatus::Cancelled, AppointmentStatus::NoShow];
    $loads = $shown->map(fn ($list) => $list->whereNotIn('status', $off)->count());
    $peak = max(1, $loads->max() ?? 0);
    $busiest = $loads->filter()->sortDesc()->keys()->first();
@endphp
<div class="mb-4"><x-stats :stats="[
    ['Scheduled', $all->whereIn('status', [AppointmentStatus::Booked, AppointmentStatus::CheckedIn])->count(), 'teal'],
    ['Completed', $all->where('status', AppointmentStatus::Completed)->count(), 'green'],
    ['Cancelled / no-show', $all->whereIn('status', $off)->count(), 'gray'],
    $view === 'day' ? ['Free times', collect($slots)->where('free', true)->count(), 'gray'] : ['Busiest day', $busiest ? \Illuminate\Support\Carbon::parse($busiest)->format('D d').' ('.$loads[$busiest].')' : '–', 'gray'],
]"/></div>
@if ($view === 'day')
    @php($list = $byDay->get($date->toDateString(), collect()))
    <div class="grid items-start gap-5 xl:grid-cols-[1fr_20rem]">
        <section class="card"><div class="card-head"><h2>Appointments</h2><p class="hint">{{ $list->whereNotIn('status', [\App\Enums\AppointmentStatus::Cancelled])->count() }} booked</p></div>
            @forelse ($list as $a)
                <div class="flex flex-wrap items-center gap-x-4 gap-y-2 border-b border-slate-100 px-5 py-3.5 last:border-0 {{ $a->status->value === 'cancelled' ? 'opacity-60' : '' }}">
                    <span class="h-10 w-1.5 rounded-full" style="background: {{ $a->treatment?->color ?? '#94a3b8' }}"></span>
                    <span class="w-40 text-sm font-semibold tabular-nums">{{ $a->starts_at->format('h:i') }} – {{ $a->ends_at->format('h:i A') }}</span>
                    <div class="min-w-48 flex-1 text-sm"><a class="link" href="{{ route('patients.show', $a->patient) }}">{{ $a->patient->name }}</a> <span class="text-slate-500">{{ $a->patient->phoneLabel() }}</span><p class="hint">{{ collect([$a->treatment?->name, $a->complaint, $a->cancel_reason])->filter()->implode(' · ') ?: 'Consultation' }}</p></div>
                    @if ($a->patient->is_repeat)<x-badge tone="teal">Repeat</x-badge>@endif<x-badge :status="$a->type"/><x-badge :status="$a->status"/>
                    <div class="flex gap-2">@if ($a->status->value === 'booked' && $a->starts_at->isToday())<form method="post" action="{{ route('appointments.check-in', $a) }}">@csrf<button class="btn btn-primary btn-sm">Check in</button></form>@endif<a class="btn btn-secondary btn-sm" href="{{ route('patients.show', $a->patient) }}">Records</a><a class="btn btn-secondary btn-sm" href="{{ route('appointments.show', $a) }}">Manage</a></div>
                </div>
            @empty <x-empty>No appointments on this day.</x-empty> @endforelse
        </section>
        <section class="card"><div class="card-head"><h2>Free times</h2></div><div class="p-4">
            @if (! $slots)<p class="hint">The clinic is closed on this day.</p>
            @elseif (! collect($slots)->contains('free', true))<p class="hint">No free times left.</p>
            @else<div class="grid grid-cols-3 gap-2">@foreach ($slots as $slot)@if ($slot['free'])<a class="chip justify-center tabular-nums" href="{{ route('appointments.create', ['date' => $date->toDateString(), 'time' => $slot['time']]) }}">{{ \Illuminate\Support\Carbon::parse($slot['time'])->format('g:i A') }}</a>@endif @endforeach</div>@endif
        </div></section>
    </div>
@elseif ($view === 'week')
    <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 md:grid-cols-4 lg:grid-cols-7">
        @foreach ($days as $day)
            @php($list = $byDay->get($day->toDateString(), collect())->where('status', '!=', AppointmentStatus::Cancelled))
            <section class="card flex flex-col sm:min-h-45 gap-2 rounded-[10px] p-2.5 {{ $day->isToday() ? 'border-brand-600! shadow-[inset_0_3px_0_var(--color-brand-600)]!' : '' }}">
                <a href="{{ route('appointments.index', ['view' => 'day', 'date' => $day->toDateString()]) }}" class="flex items-baseline justify-between hover:underline"><span class="eyebrow mb-0">{{ $day->format('D') }}</span><span class="font-display text-lg leading-tight font-bold text-slate-900">{{ $day->day }}</span></a>
                @forelse ($list as $a)<a href="{{ route('appointments.show', $a) }}" class="block rounded-lg border-l-4 px-2 py-1.5 text-xs tone-{{ $a->status->tone() }} hover:brightness-95" style="border-color: {{ $a->treatment?->color ?? '#7d9294' }}"><span class="code font-semibold">{{ $a->starts_at->format('g:i A') }}</span><span class="block truncate font-semibold">{{ $a->patient->name }}</span><span class="block truncate">{{ $a->treatment?->name ?? $a->type->label() }}</span></a>
                @empty<span class="text-slate-500" aria-hidden="true">—</span>@endforelse
                <p class="hint mt-auto pt-2">{{ $list->pluck('patient_id')->unique()->count() }} {{ Str::plural('patient', $list->pluck('patient_id')->unique()->count()) }}</p>
                <div class="load" title="{{ $list->count() }} booked"><span style="width: {{ $list->count() / $peak * 100 }}%"></span></div>
                @if ($day->gte(today()))<a class="rounded-lg px-2.5 py-1 text-[13px] font-semibold text-slate-500 hover:bg-slate-100 hover:text-slate-900" href="{{ route('appointments.create', ['date' => $day->toDateString()]) }}" aria-label="Book on {{ $day->format('d M') }}">+ Add</a>@endif
            </section>
        @endforeach
    </div>
@else
    <div class="card overflow-x-auto"><div class="grid min-w-[56rem] grid-cols-7">
        @foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $name)<div class="eyebrow mb-0 border-b border-slate-200 px-3 py-2">{{ $name }}</div>@endforeach
        @foreach ($days as $day)
            @php($list = $byDay->get($day->toDateString(), collect())->where('status', '!=', AppointmentStatus::Cancelled))
            <div class="min-h-28 border-r border-b border-slate-100 p-2 {{ $day->month !== $date->month ? 'bg-slate-50 opacity-60' : '' }}">
                <div class="mb-1 flex items-center justify-between">
                    <a href="{{ route('appointments.index', ['view' => 'day', 'date' => $day->toDateString()]) }}" class="rounded-md px-1.5 py-0.5 text-sm font-semibold {{ $day->isToday() ? 'bg-brand-600 text-white hover:bg-brand-700' : 'hover:bg-slate-100' }}">{{ $day->day }}</a>
                    @if ($day->gte(today()))<a class="rounded-md px-2 text-slate-400 hover:bg-slate-100 hover:text-brand-700" href="{{ route('appointments.create', ['date' => $day->toDateString()]) }}" aria-label="Book on {{ $day->format('d M') }}">+</a>@endif
                </div>
                @if ($list->isNotEmpty())<div class="load mb-1.5"><span style="width: {{ min(100, $list->count() / $peak * 100) }}%"></span></div>@endif
                @foreach ($list->take(3) as $a)<a href="{{ route('appointments.show', $a) }}" class="mb-1 block truncate rounded-md px-1.5 py-0.5 text-xs tone-{{ $a->status->tone() }}" title="{{ $a->starts_at->format('h:i A') }} {{ $a->patient->name }} · {{ $a->treatment?->name ?? $a->type->label() }} · {{ $a->status->label() }}"><span class="font-semibold tabular-nums">{{ $a->starts_at->format('g:i') }}</span> {{ $a->patient->name }}</a>@endforeach
                @if ($list->count() > 3)<a class="link px-1.5 text-xs" href="{{ route('appointments.index', ['view' => 'day', 'date' => $day->toDateString()]) }}">{{ $list->count() - 3 }} more</a>@endif
            </div>
        @endforeach
    </div></div>
@endif
