{{-- Type and press Enter. The tags are sent as one comma-separated value. --}}
@props(['name', 'label', 'value' => '', 'suggestions' => [], 'placeholder' => 'Type and press Enter', 'tone' => 'teal'])
<div x-data="tagInput(@js(old($name, $value) ?? ''))">
    <label class="label" for="tag-{{ $name }}">{{ $label }}</label>
    <input type="hidden" name="{{ $name }}" x-ref="value" value="{{ old($name, $value) }}">
    <div class="input flex h-auto flex-wrap items-center gap-1.5 py-1.5! focus-within:border-brand-600">
        <template x-for="tag in tags" :key="tag"><span class="badge tone-{{ $tone }} max-w-full gap-1 py-1 whitespace-normal"><span x-text="tag"></span><button type="button" class="px-1 leading-none" @click="remove(tag)" :aria-label="`Remove ${tag}`">×</button></span></template>
        <input id="tag-{{ $name }}" type="text" maxlength="120" class="min-w-40 flex-1 bg-transparent py-1 text-sm outline-none" x-model="text" placeholder="{{ $placeholder }}"
            @keydown.enter.prevent="add()" @keydown.comma.prevent="add()" @keydown.backspace="text === '' && tags.length && remove(tags[tags.length - 1])" @blur="add()">
    </div>
    @if ($suggestions)<div class="mt-2 flex flex-wrap gap-1.5">@foreach ($suggestions as $option)<button type="button" class="chip" :class="tags.includes(@js($option)) && 'chip-on'" @click="toggle(@js($option))">{{ $option }}</button>@endforeach</div>@endif
</div>
