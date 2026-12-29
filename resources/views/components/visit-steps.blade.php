{{-- The six steps of a visit. On the consultation screen steps 3 to 6 switch panels without leaving the page. --}}
@props(['current', 'patient' => null, 'visit' => null, 'inPage' => false])
@php
    $consultation = $visit?->consultation;
    $clinical = auth()->user()->can('clinical.manage');
    $finished = $consultation && ! $consultation->isDraft();
    $open = $consultation && $clinical ? route('consultations.show', $consultation) : null;
    $bill = $visit?->invoices->where('status', '!=', \App\Enums\InvoiceStatus::Cancelled)->isNotEmpty();
    $steps = [
        1 => ['Registration', $visit ? route('visits.create', ['patient' => $visit->patient_id]) : route('visits.create'), (bool) $visit, null],
        2 => ['Payment & billing', $visit && auth()->user()->can('billing.manage') ? route('invoices.create', [$visit->patient_id, 'visit' => $visit->id]) : null, $bill, null],
        3 => ['Consultation', $open ? $open.'#chart' : null, $finished, 'chart'],
        4 => ['Prescription', $open ? $open.'#prescription' : null, $finished, 'prescription'],
        5 => ['Save & print', $open ? $open.'#finish' : null, $finished, 'finish'],
        6 => ['Follow-up', $open ? $open.'#followup' : null, $finished && $consultation->followUp?->appointment, 'followup'],
    ];
@endphp
<nav class="steps" aria-label="Visit steps">
    @foreach ($steps as $number => [$label, $url, $done, $panel])
        @if ($inPage && $panel)
            <button type="button" class="step {{ $done ? 'step-done' : '' }}" :class="step === {{ $number }} && 'step-on'" :aria-current="step === {{ $number }} ? 'step' : null" @click="tab = '{{ $panel }}'"><span class="step-dot">{{ $done ? '✓' : $number }}</span>{{ $label }}</button>
        @elseif ($url)
            <a href="{{ $url }}" class="step {{ $done ? 'step-done' : '' }} {{ $current === $number ? 'step-on' : '' }}" @if ($current === $number) aria-current="step" @endif><span class="step-dot">{{ $done && $current !== $number ? '✓' : $number }}</span>{{ $label }}</a>
        @else
            <span class="step {{ $done ? 'step-done' : '' }}"><span class="step-dot">{{ $done ? '✓' : $number }}</span>{{ $label }}</span>
        @endif
    @endforeach
</nav>
