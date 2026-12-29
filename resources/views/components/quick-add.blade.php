{{-- Dialog that adds a missing treatment or medicine to the catalog and offers it on the page straight away. --}}
@props(['library'])
@php($medicine = $library === 'medicines')
<dialog id="quick-{{ $library }}" class="max-w-lg" aria-labelledby="quick-{{ $library }}-title" x-data="quickAdd('{{ $library }}', '{{ route('libraries.quick', $library) }}')" @quick-name.window="$event.detail.library === library && (form.name = $event.detail.name)">
    <form class="space-y-4 p-5" @submit.prevent="save()">
        <div><h2 id="quick-{{ $library }}-title">{{ $medicine ? 'Add a medicine' : 'Add a treatment' }}</h2><p class="hint mt-1">It is saved in the catalog. {{ $medicine ? 'Check the usual dose there later.' : 'Sessions and length can be set there later.' }}</p></div>
        <p x-show="error" x-cloak role="alert" class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-900" x-text="error"></p>
        <label class="block"><span class="label">Name *</span><input class="input" x-model="form.name" required maxlength="150" autofocus></label>
        @if ($medicine)
            <label class="block"><span class="label">Strength</span><input class="input" x-model="form.strength" maxlength="60" placeholder="For example 500 mg"></label>
            <label class="block"><span class="label">Allergy keywords</span><input class="input" x-model="form.allergy_keywords" maxlength="250" placeholder="For example penicillin"><span class="hint mt-1 block">Separate with commas. Without these, only the medicine's own name is compared with recorded allergies.</span></label>
        @else
            <label class="block"><span class="label">Price (₹) *</span><input class="input" type="number" min="0" step="0.01" x-model="form.price" required></label>
        @endif
        <div class="flex gap-2"><button class="btn btn-primary" :disabled="busy" x-text="busy ? 'Adding…' : 'Add'">Add</button><button type="button" class="btn btn-secondary" data-close>Cancel</button></div>
    </form>
</dialog>
