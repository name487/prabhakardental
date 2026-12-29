{{-- The main slot sits between medical conditions and sensitivity; the "more" slot joins the optional details at the end. --}}
@props(['conditions', 'history' => null, 'more' => null])
@php($library = $conditions->concat($history?->conditions ?? [])->unique('id'))
@php($chosen = array_map('intval', old('condition_ids', $history?->conditions->pluck('id')->all() ?? [])))
<section class="form-part"><h3>Medical conditions</h3>
    <x-tag-input name="other_conditions" label="Conditions diagnosed" :value="$history?->other_conditions" :library="$library->where('type', 'condition')" :chosen="$chosen" tone="amber" placeholder="Type a condition and press Enter, e.g. Type 2 diabetes"/>
    <x-field name="current_medicines" label="Medicines currently taking" type="textarea" rows="1" :value="$history?->current_medicines" placeholder="e.g. Metformin 500 mg twice a day"/>
</section>
{{ $slot }}
<section class="form-part"><h3>Sensitivity</h3>
    <x-tag-input name="sensitivities" label="Triggers" :value="$history?->sensitivities" :suggestions="['Cold', 'Hot', 'Sweet', 'Biting pressure', 'Brushing']" none="None" placeholder="Type a trigger and press Enter, e.g. Cold water on lower left"/>
    <x-field name="sensitivity_notes" label="Location & severity" :value="$history?->sensitivity_notes" placeholder="e.g. Lower-left molar, mild, fades within seconds"/>
</section>
<section class="form-part"><h3>Allergies</h3>
    <x-tag-input name="other_allergies" label="Allergens" :value="$history?->other_allergies" :library="$library->where('type', 'allergy')" :chosen="$chosen" none="None known" tone="red" placeholder="Type an allergen and press Enter, e.g. Iodine"/>
    <x-field name="allergy_notes" label="Reaction notes" :value="$history?->allergy_notes" placeholder="e.g. Rash from penicillin, swelling from latex gloves"/>
</section>
<details class="form-part" @if ($errors->any()) open @endif><summary class="font-semibold text-slate-900">More details (optional)</summary>
    <div class="mt-4 space-y-4">{{ $more }}
        <div class="grid gap-4 md:grid-cols-3">
            <x-field name="previous_medical_history" label="Previous medical history" type="textarea" :value="$history?->previous_medical_history"/>
            <x-field name="previous_dental_history" label="Previous dental history" type="textarea" :value="$history?->previous_dental_history"/>
            <x-field name="notes" label="Additional notes" type="textarea" :value="$history?->notes"/>
        </div></div>
</details>
