@props(['stats'])
<dl class="card grid grid-cols-2 gap-px overflow-hidden bg-slate-200! {{ count($stats) > 4 ? 'sm:grid-cols-3' : '' }} {{ count($stats) > 6 ? 'lg:grid-cols-7' : (count($stats) > 4 ? 'lg:grid-cols-6' : 'sm:grid-cols-4') }}">
    @foreach ($stats as [$label, $value, $tone])
        <div class="flex flex-col bg-white px-4 py-3.5 {{ $loop->last && $loop->odd ? 'col-span-2' : '' }} {{ $loop->last && $loop->count % 3 === 1 && $loop->count > 4 ? 'sm:col-span-3 lg:col-span-1' : 'sm:col-span-1' }}">
            <dt class="eyebrow mb-0.5">{{ $label }}</dt>
            <dd class="font-display text-2xl font-bold tabular-nums {{ $value && $tone === 'red' ? 'text-red-700' : ($value && $tone === 'amber' ? 'text-amber-700' : 'text-slate-900') }}">{{ $value }}</dd>
        </div>
    @endforeach
</dl>
