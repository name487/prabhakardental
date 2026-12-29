{{-- Front view of one FDI tooth. Roots point away from the biting edge. --}}
@props(['number'])
@php
    $quadrant = intdiv($number, 10);
    $position = $number % 10;
    $primary = $quadrant > 4;
    $upper = in_array($quadrant, [1, 2, 5, 6]);
    $kind = $primary ? ($position >= 4 ? 'molar' : ($position === 3 ? 'canine' : 'incisor')) : ($position >= 6 ? 'molar' : ($position >= 4 ? 'premolar' : ($position === 3 ? 'canine' : 'incisor')));
    // Drawn as an upper tooth: roots at the top, biting edge at the bottom.
    [$roots, $crown] = match ($kind) {
        'molar' => [$upper ? 'M6 34C4 22 4 12 7 5c4 5 6 14 8 23 1-9 2-18 5-24 3 6 4 15 5 24 2-9 4-18 8-23 3 7 3 17 1 29z' : 'M6 34C3 22 4 11 8 5c4 6 7 15 9 24h6c2-9 5-18 9-24 4 6 5 17 2 29z', 'M5 33c-3 8-3 17 1 24 3 3 6 1 8-1 2 2 4 3 6 1 2 2 4 1 6-1 2 2 5 4 8 1 4-7 4-16 1-24-9-4-21-4-30 0z'],
        'premolar' => ['M12 34C10 22 12 11 17 4c2 4 3 9 3 13 0-4 1-9 3-13 5 7 7 18 5 30z', 'M11 33c-4 8-3 17 0 22 3 3 6 0 9 3 3-3 6 0 9-3 3-5 4-14 0-22-6-3-12-3-18 0z'],
        'canine' => ['M13 34C12 21 15 9 20 2c5 7 8 19 7 32z', 'M12 33c-4 8-2 16 2 21l6 6 6-6c4-5 6-13 2-21-5-3-11-3-16 0z'],
        default => ['M14 34C13 22 16 11 20 5c4 6 7 17 6 29z', 'M13 33c-3 8-4 17-3 25 6 2 14 2 20 0 1-8 0-17-3-25-4-3-10-3-14 0z'],
    };
@endphp
<button type="button" class="tooth" :class="selected.includes({{ $number }}) && 'tooth-on'" :aria-pressed="selected.includes({{ $number }})" :title="toothTitle({{ $number }})" :aria-label="toothTitle({{ $number }})" @click="toggleTooth({{ $number }})">
    @if ($upper)<span class="text-xs font-semibold text-slate-700 tabular-nums">{{ $number }}</span>@endif
    <svg viewBox="0 0 40 64" class="{{ $primary ? 'h-11' : 'h-15' }} w-full max-w-11">
        <g stroke="#64748b" stroke-width="1.4" stroke-linejoin="round" @if (! $upper) transform="matrix(1 0 0 -1 0 64)" @endif>
            <path d="{{ $roots }}" fill="#fdf6e3"/>
            <path d="{{ $crown }}" :fill="toothColor({{ $number }})"/>
        </g>
        <text x="20" y="{{ $upper ? 50 : 22 }}" text-anchor="middle" font-size="13" font-weight="700" fill="#1e293b" x-text="toothSymbol({{ $number }})"></text>
    </svg>
    @if (! $upper)<span class="text-xs font-semibold text-slate-700 tabular-nums">{{ $number }}</span>@endif
    <span class="mt-0.5 h-1.5 w-6 rounded-full" :class="{ in_progress: 'bg-amber-500', planned: 'bg-blue-500', recommended: 'bg-violet-500', completed: 'bg-emerald-500' }[toothStatus({{ $number }})] ?? 'bg-transparent'"></span>
</button>
