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
    ['Cancelled or did not come', $all->whereIn('status', $off)->count(), 'gray'],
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
@elseif ($view === 'week')
    <div class="overflow-x-auto pb-2"><div class="grid min-w-[60rem] grid-cols-7 gap-2.5">
        @foreach ($days as $day)
            @php($list = $byDay->get($day->toDateString(), collect())->where('status', '!=', AppointmentStatus::Cancelled))
            <section class="card flex min-h-96 flex-col p-2.5 {{ $day->isToday() ? 'border-brand-600!' : '' }}">
                <a href="{{ route('appointments.index', ['view' => 'day', 'date' => $day->toDateString()]) }}" class="flex items-baseline justify-between px-1 hover:underline"><span class="eyebrow mb-0">{{ $day->format('D') }}</span><span class="font-display text-lg font-semibold {{ $day->isToday() ? 'text-brand-700' : 'text-slate-900' }}">{{ $day->day }}</span></a>
                <div class="load my-2" title="{{ $list->count() }} booked"><span style="width: {{ $list->count() / $peak * 100 }}%"></span></div>
                <div class="flex-1 space-y-1.5">
                    @foreach ($list as $a)<a href="{{ $a->status->value === 'booked' ? route('appointments.edit', $a) : route('patients.show', $a->patient) }}" class="block rounded-lg border-l-4 px-2 py-1.5 text-xs tone-{{ $a->status->tone() }} hover:brightness-95" style="border-color: {{ $a->treatment?->color ?? '#7d9294' }}"><span class="code font-semibold">{{ $a->starts_at->format('g:i A') }}</span><span class="block truncate font-semibold">{{ $a->patient->name }}</span><span class="block truncate">{{ $a->treatment?->name ?? $a->type->label() }}</span></a>@endforeach
                </div>
                @if ($day->gte(today()))<a class="mt-2 rounded-lg border border-dashed border-slate-300 py-1.5 text-center text-xs font-medium text-slate-500 hover:border-brand-500 hover:text-brand-700" href="{{ route('appointments.create', ['date' => $day->toDateString()]) }}" aria-label="Book on {{ $day->format('d M') }}">+ Add</a>@endif
            </section>
        @endforeach
    </div></div>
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
                @foreach ($list->take(2) as $a)<a href="{{ $a->status->value === 'booked' ? route('appointments.edit', $a) : route('patients.show', $a->patient) }}" class="mb-1 block truncate rounded-md px-1.5 py-0.5 text-xs tone-{{ $a->status->tone() }}" title="{{ $a->starts_at->format('h:i A') }} {{ $a->patient->name }} · {{ $a->treatment?->name ?? $a->type->label() }} · {{ $a->status->label() }}"><span class="font-semibold tabular-nums">{{ $a->starts_at->format('g:i') }}</span> {{ $a->patient->name }}</a>@endforeach
                @if ($list->count() > 2)<a class="link px-1.5 text-xs" href="{{ route('appointments.index', ['view' => 'day', 'date' => $day->toDateString()]) }}">{{ $list->count() - 2 }} more</a>@endif
            </div>
        @endforeach
    </div></div>
@endif
