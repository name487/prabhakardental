<x-layout :title="'History: '.$patient->name">
<div x-data="{ type: '' }">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div><h1>{{ $patient->name }}: full history</h1><p class="hint">{{ $patient->patient_code }} · {{ $patient->ageGender() }}</p></div>
        <a href="{{ route('patients.show', $patient) }}" class="btn btn-secondary">Back to profile</a>
    </div>
    <div class="mb-4 flex flex-wrap gap-2">
        <button type="button" class="chip" :class="type === '' && 'chip-on'" @click="type = ''">Everything</button>
        @foreach ($events->pluck('type')->unique()->sort() as $type)<button type="button" class="chip" :class="type === '{{ $type }}' && 'chip-on'" @click="type = '{{ $type }}'">{{ $type }}</button>@endforeach
    </div>
    @foreach ($events->groupBy(fn ($e) => $e['at']->format('d M Y')) as $day => $list)
        <section class="card mb-3" x-show="!type || @js($list->pluck('type')->unique()->values()).includes(type)">
            <h2 class="border-b border-slate-100 px-5 py-2.5 text-sm">{{ $day }}</h2>
            @foreach ($list as $e)
                <div class="flex gap-4 border-b border-slate-100 px-5 py-3 text-sm last:border-0" x-show="!type || type === '{{ $e['type'] }}'">
                    <span class="w-18 shrink-0 text-slate-500 tabular-nums">{{ $e['at']->format('h:i A') }}</span>
                    <span class="w-32 shrink-0 text-slate-500">{{ $e['type'] }}</span>
                    <div class="min-w-0"><p class="font-medium">@if ($e['url'])<a class="link" href="{{ $e['url'] }}">{{ $e['title'] }}</a>@else{{ $e['title'] }}@endif</p>@if ($e['detail'])<p class="whitespace-pre-line text-slate-600">{{ $e['detail'] }}</p>@endif</div>
                </div>
            @endforeach
        </section>
    @endforeach
</div>
</x-layout>
