{{-- Single-series column chart with hover read-out. The table under it carries every value. --}}
@props(['title', 'series', 'money' => false, 'color' => '#257de0', 'unit' => ''])
@php
    $format = fn ($value) => $money ? \App\Support\Money::format($value) : number_format($value).($unit ? ' '.$unit : '');
    $max = max(array_column($series, 'value') ?: [0]);
    $power = $max > 0 ? 10 ** floor(log10($max)) : 1;
    $top = $max > 0 ? collect([1, 2, 5, 10])->map(fn ($m) => $m * $power)->first(fn ($v) => $v >= $max) : 1;
    if (! $money) { $top = max(2, (int) ceil($top)); }
    [$w, $h, $left, $bottom] = [640, 200, 56, 24];
    $band = ($w - $left) / max(1, count($series));
    $bar = min(24, max(2, $band - 2));
    $every = (int) ceil(count($series) / 8);
@endphp
<section class="card p-5"><h2>{{ $title }}</h2>
    @if ($max == 0) <x-empty>Nothing recorded in this period.</x-empty> @else
    <div x-data="chart" class="relative mt-4" @mouseleave="tip = null">
        <svg viewBox="0 0 {{ $w }} {{ $h + $bottom }}" class="w-full" role="img" aria-label="{{ $title }}. Values are in the table below.">
            @foreach ([0, .5, 1] as $tick)<line x1="{{ $left }}" x2="{{ $w }}" y1="{{ 8 + ($h - 8) * (1 - $tick) }}" y2="{{ 8 + ($h - 8) * (1 - $tick) }}" stroke="{{ $tick ? '#e2e8f0' : '#94a3b8' }}"/><text x="{{ $left - 8 }}" y="{{ 12 + ($h - 8) * (1 - $tick) }}" text-anchor="end" font-size="11" fill="#666">{{ $money ? \App\Support\Money::format($top * $tick) : number_format($top * $tick, fmod($top * $tick, 1) ? 1 : 0) }}</text>@endforeach
            @foreach ($series as $i => $point)
                @php($x = $left + $band * $i)@php($height = ($h - 8) * $point['value'] / $top)@php($bx = $x + ($band - $bar) / 2)@php($r = min(4, $height, $bar / 2))
                @if ($height > 0)<path d="M{{ $bx }} {{ $h }}V{{ $h - $height + $r }}q0 -{{ $r }} {{ $r }} -{{ $r }}h{{ $bar - 2 * $r }}q{{ $r }} 0 {{ $r }} {{ $r }}V{{ $h }}z" fill="{{ $color }}"/>@endif
                <rect x="{{ $x }}" y="0" width="{{ $band }}" height="{{ $h }}" fill="transparent" @mouseenter="show($event, @js($point['label']), @js($format($point['value'])))"/>
                @if ($i % $every === 0)<text x="{{ $x + $band / 2 }}" y="{{ $h + 17 }}" text-anchor="middle" font-size="11" fill="#666">{{ $point['label'] }}</text>@endif
            @endforeach
        </svg>
        <div x-show="tip" x-cloak class="pointer-events-none absolute top-0 -translate-x-1/2 rounded-md bg-slate-900 px-2.5 py-1.5 text-xs whitespace-nowrap text-white" :style="tip && `left:${tip.x}px`"><strong x-text="tip?.value"></strong> <span x-text="tip?.label"></span></div>
    </div>
    <details class="mt-2 text-sm"><summary class="link">Show as table</summary><table class="table mt-2"><tbody>@foreach ($series as $point)@if ($point['value'])<tr><td class="py-1.5!">{{ $point['label'] }}</td><td class="py-1.5! text-right tabular-nums">{{ $format($point['value']) }}</td></tr>@endif @endforeach</tbody></table></details>@endif
</section>
