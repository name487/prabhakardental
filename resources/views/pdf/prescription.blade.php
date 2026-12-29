@extends('pdf.base')
@section('title', $prescription->prescription_number)
@section('right')<strong style="font-size:11pt">{{ $prescription->doctor->name }}</strong><br><span class="muted">{{ $prescription->doctor->qualifications }}@if ($prescription->doctor->registration_number)<br>Reg. No. {{ $prescription->doctor->registration_number }}@endif</span>@endsection
@section('content')
@php($p = $prescription->patient)
@if ($prescription->status->value === 'superseded')<p style="border:1px solid #b91c1c;color:#b91c1c;padding:5px;text-align:center"><strong>SUPERSEDED: a revised prescription has been issued. Do not dispense.</strong></p>@endif
<table class="box"><tr><td><strong>{{ $p->name }}</strong></td><td>Patient ID: <strong>{{ $p->patient_code }}</strong></td><td class="right">Date: <strong>{{ $prescription->consultation->created_at->format('d M Y') }}</strong></td></tr><tr><td>{{ (int) $p->date_of_birth->diffInYears($prescription->consultation->created_at) }} years / {{ $p->gender->label() }}</td><td>Mobile: {{ $p->mobile }}</td><td class="right">{{ $prescription->prescription_number }}</td></tr></table>
@if ($prescription->diagnosis_text)<h2>Diagnosis</h2><div>{{ $prescription->diagnosis_text }}</div>@endif
@if ($prescription->items->isNotEmpty())<div style="font-size:17pt;font-weight:bold;margin:10px 0 4px;color:#0f766e">Rx</div>
<table class="grid"><thead><tr><th style="width:4%">#</th><th style="width:33%">Medicine</th><th style="width:15%">Dosage</th><th style="width:22%">Frequency</th><th style="width:11%">Duration</th><th style="width:15%">Food</th></tr></thead><tbody>@foreach ($prescription->items as $item)<tr><td>{{ $loop->iteration }}</td><td><strong>{{ $item->name }} {{ $item->strength }}</strong>@if ($item->form)<br><span class="muted">{{ $item->form }}</span>@endif @if ($item->instructions)<br>{{ $item->instructions }}@endif</td><td>{{ $item->dosage }}</td><td>{{ $item->frequency }}</td><td>{{ $item->duration }}</td><td>{{ $item->food_timing?->label() }}</td></tr>@endforeach</tbody></table>@endif
@if ($prescription->clinical_advice)<h2>Advice</h2><div class="pre">{{ $prescription->clinical_advice }}</div>@endif
@if ($prescription->special_instructions)<h2>Special instructions</h2><div class="pre">{{ $prescription->special_instructions }}</div>@endif
@if ($prescription->follow_up_date)<h2>Next follow-up</h2><div><strong>{{ $prescription->follow_up_date->format('l, d F Y') }}</strong></div>@endif
<table style="margin-top:42px;page-break-inside:avoid"><tr><td class="muted" style="vertical-align:bottom">Approved by the doctor on {{ $prescription->approved_at->format('d M Y, h:i A') }}</td><td style="width:38%;text-align:center;border-top:1px solid #334155;padding-top:4px"><strong>{{ $prescription->doctor->name }}</strong><br><span class="muted">Signature</span></td></tr></table>
@endsection
