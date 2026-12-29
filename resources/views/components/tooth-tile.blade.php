{{-- Quick selector for one FDI tooth. The dot shows its recorded condition, the line its treatment. --}}
@props(['number'])
<button type="button" class="tooth-tile" :class="selected.includes({{ $number }}) && 'tooth-tile-on'" :aria-pressed="selected.includes({{ $number }})" :title="toothTitle({{ $number }})" :aria-label="toothTitle({{ $number }})" @click="toggleTooth({{ $number }})">{{ $number }}
    <span x-show="toothSymbol({{ $number }})" class="absolute top-0.5 right-0.5 size-2 rounded-full border border-slate-400" :style="{ background: toothColor({{ $number }}) }"></span>
    <span class="absolute inset-x-1.5 bottom-0.5 h-0.5 rounded-full" :class="{ in_progress: 'bg-amber-500', planned: 'bg-blue-500', recommended: 'bg-violet-500', completed: 'bg-emerald-500' }[toothStatus({{ $number }})] ?? 'bg-transparent'"></span></button>
