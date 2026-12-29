{{-- Type and press Enter. Entries from the library are sent as condition_ids[]; anything else as one comma-separated value. --}}
@props(['name', 'label', 'value' => '', 'library' => null, 'chosen' => [], 'suggestions' => [], 'none' => null, 'placeholder' => 'Type and press Enter', 'tone' => 'teal'])
@php($known = collect($library)->map(fn ($entry) => ['id' => $entry->id, 'name' => $entry->name])->values())
<div x-data="tagInput(@js(old($name, $value) ?? ''), @js($known), @js($known->whereIn('id', $chosen)->pluck('name')->values()))">
    <label class="label" for="tag-{{ $name }}">{{ $label }}</label>
    <input type="hidden" name="{{ $name }}" :value="other">
    <template x-for="id in ids" :key="id"><input type="hidden" name="condition_ids[]" :value="id"></template>
    <div class="input flex h-auto flex-wrap items-center gap-1.5 py-1.5! focus-within:border-brand-600">
        <template x-for="tag in tags" :key="tag"><span class="badge tone-{{ $tone }} max-w-full gap-1 py-1 whitespace-normal"><span x-text="tag"></span><button type="button" class="px-1 leading-none" @click="remove(tag)" :aria-label="`Remove ${tag}`">×</button></span></template>
        <input id="tag-{{ $name }}" type="text" maxlength="120" autocomplete="off" class="min-w-40 flex-1 bg-transparent py-1 text-sm outline-none placeholder:text-slate-400" x-model="text" placeholder="{{ $placeholder }}"
            @keydown.enter.prevent="add()" @keydown.comma.prevent="add()" @keydown.backspace="text === '' && tags.length && remove(tags[tags.length - 1])" @blur="add()">
    </div>
    <div class="mt-2 flex flex-wrap items-center gap-1.5"><span class="hint">Quick add:</span>
        @foreach ([...$known->pluck('name'), ...$suggestions, ...($none ? [$none] : [])] as $option)<button type="button" class="chip min-h-7! px-2.5! py-0.5! text-xs!" :class="tags.includes(@js($option)) && 'chip-on'" :aria-pressed="tags.includes(@js($option))" @click="toggle(@js($option))"><span x-text="tags.includes(@js($option)) ? '✓' : '+'" aria-hidden="true">+</span>{{ $option }}</button>@endforeach</div>
    @error($name)<p class="mt-1 text-[13px] text-red-700">{{ $message }}</p>@enderror
</div>
