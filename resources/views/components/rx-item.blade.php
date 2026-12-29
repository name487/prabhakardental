{{-- One prescribed medicine, chosen entirely from drop-downs. Expects `item` and `index` in the Alpine scope. --}}
@props(['prefix' => null])
<div class="rounded-lg border border-slate-200 p-3">
    <div class="mb-2 flex items-center justify-between gap-2"><p class="text-sm font-semibold"><span x-text="index + 1"></span>. <span x-text="item.label"></span></p><button type="button" class="btn btn-danger btn-sm" @click="removeItem(index)">Remove</button></div>
    @if ($prefix)<input type="hidden" :name="`{{ $prefix }}[${index}][medicine_id]`" :value="item.medicine_id">@endif
    <div class="grid grid-cols-2 gap-2 lg:grid-cols-3">
        @foreach (['dosage' => ['Dosage', 'dosage'], 'frequency' => ['Frequency', 'frequency'], 'duration' => ['Duration', 'duration']] as $field => [$label, $group])
            <label class="block"><span class="label">{{ $label }}</span><select class="input input-sm" @if ($prefix) :name="`{{ $prefix }}[${index}][{{ $field }}]`" @endif @change="item.{{ $field }} = $event.target.value; changed()">
                <option value="" :selected="!item.{{ $field }}">Choose</option><template x-for="choice in choices('{{ $group }}', item.{{ $field }})" :key="choice"><option :value="choice" x-text="choice" :selected="choice === item.{{ $field }}"></option></template></select></label>
        @endforeach
        <label class="block"><span class="label">Food</span><select class="input input-sm" @if ($prefix) :name="`{{ $prefix }}[${index}][food_timing]`" @endif @change="item.food_timing = $event.target.value; changed()"><option value="">Not specified</option><template x-for="food in foodTimings" :key="food.value"><option :value="food.value" x-text="food.label" :selected="food.value === item.food_timing"></option></template></select></label>
        <label class="col-span-2 block"><span class="label">Instructions</span><input class="input input-sm" list="instruction-list" maxlength="250" @if ($prefix) :name="`{{ $prefix }}[${index}][instructions]`" @endif :value="item.instructions ?? ''" @input="item.instructions = $event.target.value; changed()"></label>
    </div>
</div>
