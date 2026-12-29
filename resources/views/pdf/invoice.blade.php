@extends('pdf.base')
@section('title', $invoice->invoice_number)
@section('right')<strong style="font-size:13pt">INVOICE</strong><br>{{ $invoice->invoice_number }}<br><span class="muted">{{ $invoice->invoice_date->format('d M Y') }}</span>@endsection
@section('content')
@if ($invoice->status->value === 'cancelled')<p style="border:1px solid #b91c1c;color:#b91c1c;padding:5px;text-align:center"><strong>CANCELLED</strong></p>@endif
<table class="box"><tr><td><strong>{{ $invoice->patient->name }}</strong></td><td>Patient ID: <strong>{{ $invoice->patient->patient_code }}</strong></td><td class="right">Mobile: {{ $invoice->patient->phoneLabel() }}</td></tr></table>
<table class="grid"><thead><tr><th style="width:5%">#</th><th>Description</th><th class="right" style="width:22%">Amount</th></tr></thead><tbody>@foreach ($invoice->items as $item)<tr><td>{{ $loop->iteration }}</td><td>{{ $item->description }}</td><td class="right">@money($item->amount)</td></tr>@endforeach</tbody></table>
<table style="width:46%;margin:10px 0 0 54%">@foreach (array_filter(['Subtotal' => $invoice->subtotal, 'Discount' => (float) $invoice->discount ? '-'.$invoice->discount : null, 'Total' => $invoice->total, 'Amount paid' => $invoice->amount_paid, 'Balance due' => $invoice->balance()], fn ($v) => $v !== null) as $label => $value)<tr class="{{ in_array($label, ['Total', 'Balance due']) ? 'total' : '' }}"><td style="padding:3px 7px">{{ $label }}</td><td class="right" style="padding:3px 7px">@money($value)</td></tr>@endforeach</table>
@if ($invoice->payments->isNotEmpty())<h2>Payments</h2><table class="grid"><thead><tr><th>Receipt</th><th>Date</th><th>Method</th><th class="right">Amount</th></tr></thead><tbody>@foreach ($invoice->payments as $p)<tr><td>{{ $p->receipt_number }}</td><td>{{ $p->paid_at->format('d M Y') }}</td><td>{{ $p->method->label() }}{{ $p->reference ? " ({$p->reference})" : '' }}</td><td class="right">@money($p->amount)</td></tr>@endforeach</tbody></table>@endif
@if (\App\Models\Setting::get('invoice_footer'))<p class="foot">{{ \App\Models\Setting::get('invoice_footer') }}</p>@endif
@endsection
