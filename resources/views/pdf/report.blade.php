@extends('pdf.base')
@section('title', $report['title'])
@section('right')<strong style="font-size:12pt">{{ $report['title'] }}</strong><br><span class="muted">{{ $period }}</span>@endsection
@section('content')
@php($cell = fn ($i, $v) => in_array($i, $report['money'], true) && $v !== '' ? \App\Support\Money::format($v) : $v)
<table class="grid" style="font-size:8.5pt"><thead><tr>@foreach ($report['columns'] as $i => $c)<th class="{{ in_array($i, $report['money'], true) ? 'right' : '' }}">{{ $c }}</th>@endforeach</tr></thead><tbody>
@forelse ($report['rows'] as $row)<tr>@foreach ($row as $i => $v)<td class="{{ in_array($i, $report['money'], true) ? 'right' : '' }}">{{ $cell($i, $v) }}</td>@endforeach</tr>@empty<tr><td colspan="{{ count($report['columns']) }}">No records for this period.</td></tr>@endforelse
@if ($report['totals'] && $report['rows'])<tr class="total">@foreach ($report['totals'] as $i => $v)<td class="{{ in_array($i, $report['money'], true) ? 'right' : '' }}">{{ $cell($i, $v) }}</td>@endforeach</tr>@endif</tbody></table>
<p class="foot">Generated {{ now()->format('d M Y, h:i A') }}. Contains confidential patient information.</p>
@endsection
