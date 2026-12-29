@props(['id', 'title', 'width' => 'max-w-lg'])
<dialog id="{{ $id }}" class="{{ $width }}" aria-labelledby="{{ $id }}-title">
    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-3">
        <h2 id="{{ $id }}-title">{{ $title }}</h2>
        <button type="button" data-close class="rounded-lg p-2 text-slate-500 hover:bg-slate-100" aria-label="Close"><x-icon name="close"/></button>
    </div>
    <div class="p-5">{{ $slot }}</div>
</dialog>
