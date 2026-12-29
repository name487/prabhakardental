@props(['conditions', 'history' => null])
@php($chosen = collect(old('condition_ids', $history?->conditions->pluck('id')->all() ?? []))->map(fn ($id) => (int) $id))
<div class="space-y-5">
    @foreach (['condition' => 'Medical conditions', 'allergy' => 'Known allergies'] as $type => $heading)
        <fieldset>
            <legend class="label">{{ $heading }}</legend>
            <div class="grid grid-cols-2 gap-2 md:grid-cols-4">
                @foreach ($conditions->where('type', $type) as $condition)
                    <label class="tick"><input type="checkbox" name="condition_ids[]" value="{{ $condition->id }}" @checked($chosen->contains($condition->id))>{{ $condition->name }}</label>
                @endforeach
            </div>
        </fieldset>
    @endforeach
    <div class="grid gap-4 md:grid-cols-2">
        <x-tag-input name="other_conditions" label="Other conditions or comorbidities" :value="$history?->other_conditions" tone="amber"/>
        <x-tag-input name="other_allergies" label="Other allergies" :value="$history?->other_allergies" tone="red"/>
        <x-field name="allergy_notes" label="Allergy reaction notes" :value="$history?->allergy_notes" hint="For example: rash and swelling after penicillin in 2019"/>
        <x-tag-input name="sensitivities" label="Tooth sensitivity" :value="$history?->sensitivities" :suggestions="['Cold', 'Hot', 'Sweet', 'Biting pressure', 'Brushing']" placeholder="For example: lower left, mild"/>
        <x-field name="current_medicines" label="Current medicines" type="textarea" :value="$history?->current_medicines"/>
        <x-field name="previous_medical_history" label="Previous medical history" type="textarea" :value="$history?->previous_medical_history"/>
        <x-field name="previous_dental_history" label="Previous dental history" type="textarea" :value="$history?->previous_dental_history"/>
        <x-field name="notes" label="Additional notes" type="textarea" :value="$history?->notes"/>
    </div>
</div>
