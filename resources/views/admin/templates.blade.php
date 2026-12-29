@php
    $data = ['medicines' => $medicines, 'options' => $options, 'foodTimings' => $foodTimings];
@endphp
<x-layout title="Prescription templates">
    <script type="application/json" id="template-data">@json($data, JSON_HEX_TAG | JSON_HEX_AMP)</script>
    <datalist id="instruction-list">@foreach ($options['instruction'] ?? [] as $option)<option value="{{ $option }}">@endforeach</datalist>
    <x-page-head eyebrow="Lists and prices" title="Catalog"/><x-library-nav/>
    <div x-data="prescriptionTemplates"><section class="card"><div class="card-head"><div><h2>Prescription templates</h2><p class="hint">Sets of medicines you prescribe together. You can change them each time you use them.</p></div><button type="button" class="btn btn-primary" @click="edit(null)"><x-icon name="plus"/>Add template</button></div>
        @forelse ($templates as $t)<div class="flex flex-wrap items-center gap-4 border-b border-slate-100 px-5 py-3.5 text-sm last:border-0 {{ $t->is_active ? '' : 'text-slate-400' }}"><div class="flex-1"><p class="font-medium">{{ $t->name }}</p><p class="hint">{{ collect($t->items)->map(fn ($i) => $medicines->firstWhere('id', $i['medicine_id'])['label'] ?? '')->filter()->implode(', ') }}</p></div><button type="button" class="btn btn-secondary btn-sm" @click="edit(@js($t->only(['id', 'name', 'clinical_advice', 'items'])))">Edit</button><form method="post" action="{{ route('templates.toggle', $t) }}">@csrf<button class="btn btn-secondary btn-sm">{{ $t->is_active ? 'Switch off' : 'Switch on' }}</button></form></div>
        @empty <x-empty>No templates yet. Add one for prescriptions you write often.</x-empty> @endforelse</section>
        <dialog x-ref="dialog" class="max-w-5xl" aria-labelledby="template-title"><form method="post" :action="editing?.id ? `{{ route('templates.index') }}/${editing.id}` : '{{ route('templates.store') }}'" class="p-5">@csrf<template x-if="editing?.id"><input type="hidden" name="_method" value="put"></template><h2 id="template-title" class="mb-4" x-text="editing?.id ? 'Edit template' : 'New template'"></h2>
            <div class="mb-4 grid gap-4 md:grid-cols-2"><label><span class="label">Name *</span><input name="name" class="input" x-model="name" required maxlength="150"></label><label><span class="label">Advice</span><input name="clinical_advice" class="input" x-model="advice" maxlength="250"></label></div>
            <div class="grid gap-5 lg:grid-cols-[1fr_20rem]"><div class="space-y-3"><p class="hint" x-show="!items.length">Pick medicines from the list.</p><template x-for="(item, index) in items" :key="item.medicine_id"><x-rx-item prefix="items"/></template></div><div><x-medicine-picker/></div></div>
            <div class="mt-5 flex gap-2"><button class="btn btn-primary" :disabled="!items.length">Save template</button><button type="button" class="btn btn-secondary" data-close>Cancel</button></div></form></dialog></div>
    <x-quick-add library="medicines"/>
</x-layout>
