{{-- FDI chart, patient's right on the left. Needs the toothView methods, `selected` and `showPrimary` in the surrounding Alpine component. --}}
@props(['conditions'])
@php($sets = ['permanent' => \App\Support\Teeth::permanent(), 'primary' => \App\Support\Teeth::primary()])
<div class="overflow-x-auto p-4"><div class="min-w-[38rem]">
    <div class="mb-1 flex justify-between text-xs text-slate-500"><span>Patient's right</span><span>Patient's left</span></div>
    @foreach ([['permanent', 'upper'], ['primary', 'upper'], ['primary', 'lower'], ['permanent', 'lower']] as [$set, $arch])
        @php($row = $sets[$set][$arch])@php($half = count($row) / 2)
        <div @if ($set === 'primary') x-show="showPrimary" x-cloak @endif class="flex justify-center {{ $arch === 'lower' && $set === 'permanent' ? 'border-t border-slate-200 pt-2 mt-2' : '' }}">
            @foreach (array_chunk($row, (int) $half) as $side => $teeth)<div class="grid {{ $set === 'primary' ? 'w-1/3 grid-cols-5' : 'flex-1 grid-cols-8' }} {{ $side === 0 ? 'border-r-2 border-slate-300 pr-1' : 'pl-1' }}">@foreach ($teeth as $number)<x-tooth :number="$number"/>@endforeach</div>@endforeach
        </div>
    @endforeach
</div></div>
<div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 border-t border-slate-100 px-5 py-3 text-xs text-slate-600">
    @foreach ($conditions as $condition)<span class="inline-flex items-center gap-1.5"><span class="size-3 rounded-sm border border-slate-400" style="background: {{ $condition->color }}"></span>{{ $condition->name }}{{ $condition->symbol !== 'H' ? " ({$condition->symbol})" : '' }}</span>@endforeach
    <span class="w-full"></span>@foreach (['bg-violet-500' => 'Recommended', 'bg-blue-500' => 'Planned', 'bg-amber-500' => 'In progress', 'bg-emerald-500' => 'Completed'] as $class => $label)<span class="inline-flex items-center gap-1.5"><span class="h-1.5 w-5 rounded-full {{ $class }}"></span>Treatment {{ mb_strtolower($label) }}</span>@endforeach
</div>
