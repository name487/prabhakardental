@props(['stats'])
<dl class="grid grid-cols-2 gap-3 sm:grid-cols-3 {{ count($stats) > 6 ? 'xl:grid-cols-7' : 'xl:grid-cols-6' }}">
    @foreach ($stats as [$label, $value, $tone])
        <div class="card flex flex-col-reverse justify-end px-4 py-3.5">
            <dt class="mt-1 text-[13px] text-slate-600">{{ $label }}</dt>
            <dd class="text-2xl font-semibold tabular-nums {{ $value && $tone === 'red' ? 'text-red-700' : ($value && $tone === 'amber' ? 'text-amber-700' : 'text-slate-900') }}">{{ $value }}</dd>
        </div>
    @endforeach
</dl>
