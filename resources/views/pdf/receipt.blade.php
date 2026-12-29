@extends('pdf.base')
@section('title', $payment->receipt_number)
@section('right')<strong style="font-size:12pt">RECEIPT</strong><br>{{ $payment->receipt_number }}<br><span class="muted">{{ $payment->paid_at->format('d M Y, h:i A') }}</span>@endsection
@section('content')
@if ($payment->voided_at)<p style="border:1px solid #b91c1c;color:#b91c1c;padding:5px;text-align:center"><strong>VOID</strong></p>@endif
<table class="box">@foreach (['Received from' => $payment->patient->name.' ('.$payment->patient->patient_code.')', 'Against invoice' => $payment->invoice->invoice_number, 'Payment method' => $payment->method->label().($payment->reference ? ' · Ref '.$payment->reference : ''), 'Received by' => $payment->receiver->name] as $label => $value)<tr><td style="width:36%">{{ $label }}</td><td><strong>{{ $value }}</strong></td></tr>@endforeach</table>
<p style="font-size:18pt;font-weight:bold;margin:14px 0">@money($payment->amount)</p>
<p class="muted">Invoice total @money($payment->invoice->total). Balance now @money($payment->invoice->balance()).</p>
<table style="margin-top:40px"><tr><td></td><td style="width:45%;text-align:center;border-top:1px solid #334155;padding-top:4px" class="muted">Authorised signature</td></tr></table>
@endsection
