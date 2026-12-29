<x-layout title="Calendar" wide>
    @php($link = fn (array $change) => route('appointments.index', array_filter([...request()->only(['view', 'date', 'treatment', 'show']), ...$change])))
    <x-page-head eyebrow="Dentist calendar" :title="match ($view) { 'day' => $date->format('l, d F Y'), 'week' => $days[0]->format('d M').' to '.$days[6]->format('d M Y'), 'month' => $date->format('F Y') }">
        <a href="{{ route('appointments.create', ['date' => max($date->toDateString(), today()->toDateString())]) }}" class="btn btn-primary"><x-icon name="plus"/>New appointment</a>
    </x-page-head>
    <div class="mb-4 flex flex-wrap items-center gap-3">
        <div class="segmented">@foreach (['day' => 'Day', 'week' => 'Week', 'month' => 'Month'] as $key => $label)<a href="{{ $link(['view' => $key]) }}" class="segment {{ $view === $key ? 'segment-on' : '' }}" @if ($view === $key) aria-current="page" @endif>{{ $label }}</a>@endforeach</div>
        <div class="flex gap-1"><a class="btn btn-secondary btn-sm" href="{{ $link(['date' => $previous->toDateString()]) }}" aria-label="Previous">‹</a><a class="btn btn-secondary btn-sm" href="{{ $link(['date' => today()->toDateString()]) }}">Today</a><a class="btn btn-secondary btn-sm" href="{{ $link(['date' => $next->toDateString()]) }}" aria-label="Next">›</a></div>
        <div class="segmented sm:ml-auto">@foreach (['' => 'All', 'follow_up' => 'Follow-ups', 'new' => 'New patients', 'repeat' => 'Repeat patients'] as $key => $label)<a href="{{ $link(['show' => $key]) }}" class="segment {{ (string) request('show') === $key ? 'segment-on' : '' }}" @if ((string) request('show') === $key) aria-current="true" @endif>{{ $label }}</a>@endforeach</div>
        <form><input type="hidden" name="view" value="{{ $view }}"><input type="hidden" name="date" value="{{ $date->toDateString() }}">@if (request('show'))<input type="hidden" name="show" value="{{ request('show') }}">@endif<select name="treatment" class="input input-sm" data-submit aria-label="Treatment"><option value="">All treatments</option>@foreach ($treatments as $t)<option value="{{ $t->id }}" @selected((int) request('treatment') === $t->id)>{{ $t->name }}</option>@endforeach</select></form>
    </div>
    <div data-live="{{ request()->fullUrl() }}">@include('appointments.calendar-live')</div>
</x-layout>
