<div {{ $attributes->merge(['class' => 'grid grid-cols-2 gap-4 sm:grid-cols-4']) }}>
    <x-field name="systolic" label="BP upper (mmHg)" type="number" inputmode="numeric" min="50" max="300"/>
    <x-field name="diastolic" label="BP lower (mmHg)" type="number" inputmode="numeric" min="20" max="200"/>
    <x-field name="pulse" label="Pulse (per min)" type="number" inputmode="numeric" min="20" max="250"/>
    <x-field name="temperature" label="Temperature (°F)" type="number" step="0.1" min="85" max="115"/>
    <x-field name="blood_sugar" label="Blood sugar (mg/dL)" type="number" inputmode="numeric" min="20" max="900"/>
    <x-field name="oxygen_saturation" label="SpO₂ (%)" type="number" inputmode="numeric" min="50" max="100"/>
    <x-field name="weight" label="Weight (kg)" type="number" step="0.1" min="1" max="400"/>
    <x-field name="height" label="Height (cm)" type="number" step="0.1" min="30" max="250"/>
</div>
