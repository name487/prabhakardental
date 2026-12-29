@props(['compact' => false])
@php($pressure = old('systolic') || old('diastolic') ? old('systolic').'/'.old('diastolic') : '')
<div {{ $attributes->merge(['class' => 'grid grid-cols-2 gap-4 sm:grid-cols-4']) }}>
    <div x-data="{ pressure: @js($pressure), get parts() { return this.pressure.split('/').map((part) => part.trim()); } }">
        <label class="label" for="f-pressure">Blood pressure</label>
        <input id="f-pressure" class="input" x-model="pressure" placeholder="120/80" maxlength="9" pattern="\s*\d{2,3}\s*/\s*\d{2,3}\s*" title="Write both numbers with a slash, for example 120/80">
        <input type="hidden" name="systolic" :value="parts[0] ?? ''"><input type="hidden" name="diastolic" :value="parts[1] ?? ''">
        @foreach (['systolic', 'diastolic'] as $part)@error($part)<p class="mt-1 text-[13px] text-red-700">{{ $message }}</p>@enderror @endforeach
    </div>
    <x-field name="pulse" label="Pulse (bpm)" type="number" inputmode="numeric" min="20" max="250" placeholder="72"/>
    <x-field name="temperature" label="Temp (°F)" type="number" step="0.1" min="85" max="115" placeholder="98.6"/>
    <x-field name="blood_sugar" label="Blood sugar (mg/dL)" type="number" inputmode="numeric" min="20" max="900" placeholder="Random"/>
    @if ($compact)</div><details class="mt-3"><summary class="link text-[13px]">Weight, height and SpO₂</summary><div class="mt-3 grid grid-cols-2 gap-4 sm:grid-cols-4">@endif
    <x-field name="weight" label="Weight (kg)" type="number" step="0.1" min="1" max="400"/>
    <x-field name="height" label="Height (cm)" type="number" step="0.1" min="30" max="250"/>
    <x-field name="oxygen_saturation" label="SpO₂ (%)" type="number" inputmode="numeric" min="50" max="100"/>
</div>@if ($compact)</details>@endif
