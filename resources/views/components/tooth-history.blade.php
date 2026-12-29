{{-- Everything on record for each selected tooth. --}}
<template x-for="tooth in selected" :key="tooth"><div class="border-t border-slate-100 px-5 py-3 text-sm" x-show="state.teeth[tooth] || state.toothDiagnoses[tooth] || toothTreatments(tooth).length">
    <p class="mb-1 font-medium">Record for tooth <span x-text="tooth"></span></p>
    <template x-for="(row, i) in state.teeth[tooth]?.history ?? []" :key="'c' + i"><p class="text-slate-600"><span x-text="row.date"></span>: <span x-text="row.condition"></span><span x-text="row.surfaces ? ` (${row.surfaces})` : ''"></span></p></template>
    <template x-for="(row, i) in state.toothDiagnoses[tooth] ?? []" :key="'d' + i"><p class="text-slate-600"><span x-text="row.date"></span>: diagnosed <span x-text="row.name"></span></p></template>
    <template x-for="row in toothTreatments(tooth)" :key="'t' + row.id"><p class="text-slate-600"><span x-text="row.name"></span>: <span x-text="row.status_label"></span></p></template></div></template>
