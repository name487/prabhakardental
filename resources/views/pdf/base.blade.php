@php($s = fn ($key) => \App\Models\Setting::get($key))
<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><title>@yield('title')</title>
<style>
@page { margin: 14mm 15mm 16mm; }
* { box-sizing: border-box; }
body { font-family: 'DejaVu Sans', sans-serif; font-size: 9.5pt; color: #13292b; line-height: 1.4; margin: 0; }
table { width: 100%; border-collapse: collapse; } td, th { vertical-align: top; text-align: left; }
.head { border-bottom: 2px solid #0d6a6f; padding-bottom: 8px; margin-bottom: 12px; }
.clinic { font-size: 15pt; font-weight: bold; color: #0d6a6f; line-height: 1.2; } .muted { color: #64748b; font-size: 8.5pt; } .right { text-align: right; }
.box { background: #f1f5f9; padding: 7px 10px; margin-bottom: 12px; } .box td { padding: 1.5px 6px 1.5px 0; }
.grid th { background: #0d6a6f; color: #fff; font-size: 8.5pt; padding: 5px 7px; } .grid td { padding: 6px 7px; border-bottom: 1px solid #cbd5e1; } .grid tr { page-break-inside: avoid; }
h2 { font-size: 10pt; margin: 12px 0 4px; color: #0d6a6f; } .total td { font-weight: bold; } .foot { margin-top: 18px; font-size: 8pt; color: #64748b; } .pre { white-space: pre-line; }
</style></head><body>
<table class="head"><tr>@if ($s('clinic_logo'))<td style="width:62px"><img src="{{ $s('clinic_logo') }}" style="max-width:54px;max-height:54px" alt=""></td>@endif<td><div class="clinic">{{ $s('clinic_name') }}</div><div class="muted">{{ $s('clinic_address') }}</div><div class="muted">{{ collect([$s('clinic_phone') ? 'Phone: '.$s('clinic_phone') : null, $s('clinic_email')])->filter()->implode('  |  ') }}</div><div class="muted">{{ \App\Models\Setting::printedHours() }}</div></td><td class="right">@yield('right')</td></tr></table>
@yield('content')
</body></html>
