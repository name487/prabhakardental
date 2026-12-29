@props(['patient'])
@if ($patient->mobile)<a href="tel:{{ $patient->mobile }}" {{ $attributes->merge(['class' => 'link']) }}>{{ $patient->mobile }}</a>@else<span class="text-slate-500">No mobile</span>@endif
