<!doctype html>
<html dir="rtl" lang="ar"><head><meta charset="utf-8">
<style>
body{font-family:dejavusans;font-size:10.5pt;color:#1b2a3a;direction:rtl;text-align:right}
table{border-collapse:collapse;width:100%}
.muted{color:#5d6b79;font-size:9pt}
.items th{background-color:#eef1f4;padding:6px 8px;font-size:9.5pt;color:#1b2a3a}
.items td{padding:6px 8px;border-bottom:1px solid #d9dfe5}
</style></head>
<body>
@if($sale->isVoided())<div style="color:#b3261e;border:2px solid #b3261e;text-align:center;font-size:16pt;font-weight:bold;padding:6px;margin-bottom:10px">ملغاة@if($sale->void_reason) — {{ $sale->void_reason }}@endif</div>@endif
@php
  $cur = \App\Models\Setting::currency();
  $fmt = fn ($v) => rtrim(rtrim(number_format($v, 2), '0'), '.');
@endphp
<table style="border-bottom:2px solid #1b2a3a;margin-bottom:12px"><tr>
  <td style="width:50%;vertical-align:top;padding-bottom:10px">
    <div class="muted">{{ $sale->payment_type === 'cash' ? 'فاتورة بيع نقدي' : 'فاتورة بيع آجل' }}</div>
    <div style="font-size:22pt;font-weight:bold">#{{ $sale->id }}</div>
  </td>
  <td style="width:50%;vertical-align:top;padding-bottom:10px;text-align:left">
    @if($customer)
    <div style="font-size:14pt;font-weight:bold">{{ $customer->name }}</div>
    @if($customer->phone)<div dir="ltr" class="muted" style="text-align:left">{{ $customer->phone }}</div>@endif
    @if($customer->address)<div class="muted">{{ $customer->address }}</div>@endif
    @else
    <div style="font-size:14pt;font-weight:bold">{{ $sale->customer_name ?: 'بيع نقدي' }}</div>
    <div class="muted">مسجّل في الصندوق</div>
    @endif
  </td>
</tr></table>

<table style="margin-bottom:14px"><tr>
  <td style="width:30%"><div class="muted">تاريخ الفاتورة</div><div>{{ $sale->invoice_date->format('Y-m-d') }}</div></td>
  <td style="width:30%">@if($sale->payment_type === 'cash')<div class="muted">طريقة الدفع</div><div>نقدي (الصندوق)</div>@else<div class="muted">تاريخ الاستحقاق</div><div>{{ $sale->due_date->format('Y-m-d') }}</div>@endif</td>
  <td><div class="muted">البائع</div><div>{{ $sale->user?->name ?? '—' }}</div></td>
</tr></table>

<table class="items">
  <thead><tr>
    <th style="width:6%;text-align:right">#</th>
    <th style="text-align:right">الصنف</th>
    <th style="width:17%;text-align:right">الباركود</th>
    <th style="width:12%;text-align:center">الكمية</th>
    <th style="width:18%;text-align:left">السعر</th>
    <th style="width:20%;text-align:left">الإجمالي</th>
  </tr></thead>
  <tbody>
  @foreach($sale->items as $i => $it)
    @if($sale->discount > 0)
    <tr><td colspan="5" style="border-top:1px solid #d9dfe5">إجمالي البنود</td><td style="border-top:1px solid #d9dfe5;text-align:left">{{ number_format($sale->total + $sale->discount, 2) }} {{ $cur }}</td></tr>
    <tr><td colspan="5">الخصم</td><td style="text-align:left">-{{ number_format($sale->discount, 2) }} {{ $cur }}</td></tr>
    @endif
    <tr>
      <td style="color:#5d6b79">{{ $i + 1 }}</td>
      <td>{{ $it->name }}</td>
      <td style="text-align:right;font-size:9pt;color:#5d6b79">{{ $it->barcode ?: $it->product?->barcode }}</td>
      <td style="text-align:center">{{ $fmt($it->qty) }}</td>
      <td style="text-align:left">{{ number_format($it->price, 2) }}</td>
      <td style="text-align:left">{{ number_format($it->line_total, 2) }}</td>
    </tr>
  @endforeach
    <tr>
      <td colspan="5" style="border-top:2px solid #1b2a3a;border-bottom:0;font-weight:bold;font-size:12.5pt;padding-top:10px">الإجمالي بعد الخصم</td>
      <td style="border-top:2px solid #1b2a3a;border-bottom:0;font-weight:bold;font-size:12.5pt;text-align:left;padding-top:10px">{{ number_format($sale->total, 2) }} {{ $cur }}</td>
    </tr>
  </tbody>
</table>

@if($sale->notes)<p style="margin-top:12px"><span class="muted">ملاحظات:</span> {{ $sale->notes }}</p>@endif

@if($customer)
<table style="margin-top:20px;border-top:1px solid #d9dfe5"><tr>
  <td style="padding-top:8px"><span class="muted">رصيد العميل الحالي:</span> <b>{{ number_format($customer->balance, 2) }} {{ $cur }}</b></td>
</tr></table>
@endif
</body></html>
