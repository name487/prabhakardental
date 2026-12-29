<input type="search" class="input mb-3" x-model="medicineTerm" placeholder="Search medicines" aria-label="Search medicines">
<div class="max-h-[32rem] space-y-3 overflow-y-auto pr-1">
    <template x-for="[group, list] in medicineGroups" :key="group"><div><p class="label" x-text="group"></p><div class="flex flex-wrap gap-2"><template x-for="medicine in list" :key="medicine.id"><button type="button" class="chip" :class="hasMedicine(medicine.id) && 'chip-on'" :aria-pressed="hasMedicine(medicine.id)" @click="toggleMedicine(medicine)" x-text="medicine.label"></button></template></div></div></template>
    <p class="hint" x-show="!medicineGroups.length">No medicine matches.</p>
</div>
@can('libraries.clinical')<button type="button" class="link mt-3 text-[13px]" data-open="quick-medicines" @click="$dispatch('quick-name', { library: 'medicines', name: medicineTerm })" @library-added.window="medicineAdded($event.detail)">Add a medicine that is not listed</button>@endcan
