@props(['history'])
@php($allergies = $history?->allergyNames() ?? collect())
@php($alerts = $history?->conditions->where('type', 'condition') ?? collect())
@if ($allergies->isNotEmpty())
    <span class="inline-flex items-center gap-1.5 rounded-full border border-red-300 bg-red-50 px-2.5 py-0.5 text-[13px] font-semibold text-red-800"><x-icon name="alert" class="size-4"/>Allergy: {{ $allergies->implode(', ') }}</span>
@elseif (! $history)
    <x-badge tone="amber">Medical history not recorded</x-badge>
@elseif ($history->deniesAllergies())
    <x-badge tone="green">No known allergies</x-badge>
@else
    <x-badge tone="gray">No allergies recorded</x-badge>
@endif
@foreach ($alerts as $condition)<x-badge :tone="$condition->is_alert ? 'amber' : 'gray'">{{ $condition->name }}</x-badge>@endforeach
@foreach ($history?->sensitivityNames() ?? [] as $trigger)<x-badge tone="teal">Sensitive: {{ $trigger }}</x-badge>@endforeach
@if ($history?->other_conditions)<x-badge tone="amber">{{ $history->other_conditions }}</x-badge>@endif
