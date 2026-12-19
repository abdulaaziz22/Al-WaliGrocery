@php
  $cur = \App\Models\Setting::currency();
  $f = fn ($v) => number_format($v, 2);
  $debitLabel = $isCustomer ? 'عليه' : 'مشتريات'; $creditLabel = $isCustomer ? 'له' : 'مدفوع';
  $closingLabel = $isCustomer
      ? ($closing > 0 ? 'المستحق على العميل' : ($closing < 0 ? 'رصيد دائن للعميل' : 'الرصيد الختامي'))
      : ($closing > 0 ? 'المستحق للمورد' : ($closing < 0 ? 'رصيد زائد مدفوع للمورد' : 'الرصيد الختامي'));
@endphp
<!doctype html>
<html dir="rtl" lang="ar"><head><meta charset="utf-8">
<title>كشف حساب {{ $party->name }} - {{ $label }}</title>
@if($web)<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;600;700&display=swap" rel="stylesheet">@endif
<style>
body{font-family:{{ $web ? "'IBM Plex Sans Arabic', Arial, Tahoma, sans-serif" : 'xbriyaz' }};font-size:10pt;color:#1b2a3a;direction:rtl;text-align:right}
table{border-collapse:collapse;width:100%}
.muted{color:#5d6b79;font-size:9pt}
.led th{background-color:#eef1f4;color:#1b2a3a;padding:7px 8px;font-size:9pt;border-top:2px solid #1b2a3a;border-bottom:1px solid #1b2a3a}
.led td{padding:6px 8px;border-bottom:1px solid #d9dfe5;vertical-align:top}
@if($web)
*{-webkit-print-color-adjust:exact;print-color-adjust:exact}
@@page{size:A4;margin:12mm}
@@media screen{html{background:#e9edf1} body{max-width:190mm;margin:16px auto} .sheet{background:#fff;padding:12mm;box-shadow:0 2px 14px rgba(0,0,0,.18)}}
@@media print{.noprint{display:none}}
@endif
</style></head>
<body>
@if($web)<div class="noprint" style="text-align:center;margin-bottom:10px"><button onclick="window.print()" style="padding:8px 22px;font-size:14px;cursor:pointer">طباعة</button></div>@endif
<div class="sheet">

<table style="background-color:#1b2a3a"><tr>
  <td style="padding:16px 18px;width:60%;vertical-align:top">
    <div style="font-size:22pt;font-weight:bold;color:#ffffff">{{ $store['name'] }}</div>
    @if($store['location'])<div style="font-size:10pt;color:#cfd8e3">{{ $store['location'] }}</div>@endif
    @if($store['phone'])<div style="font-size:10pt;color:#cfd8e3">هاتف: {{ $store['phone'] }}</div>@endif
  </td>
  <td style="padding:16px 18px;vertical-align:top;text-align:left">
    <div style="font-size:20pt;font-weight:bold;color:#ffffff">كشف حساب</div>
    <div style="font-size:11pt;color:#cfd8e3">{{ $label }}</div>
    <div style="font-size:9pt;color:#cfd8e3">طُبع في {{ now()->format('Y-m-d') }}</div>
  </td>
</tr></table>
<table><tr><td style="background-color:#0b6e6e;height:4px;font-size:1px;line-height:4px">&nbsp;</td></tr></table>

<table style="margin-top:14px"><tr>
  <td style="width:50%;vertical-align:top;border:1px solid #d9dfe5;padding:9px 12px">
    <div class="muted">{{ $isCustomer ? 'العميل' : 'المورد' }}</div>
    <div style="font-size:13pt;font-weight:bold">{{ $party->name }}</div>
    @if($party->phone)<div class="muted">هاتف: {{ $party->phone }}</div>@endif
    @if($party->address)<div class="muted">{{ $party->address }}</div>@endif
  </td>
  <td style="width:2%"></td>
  <td style="vertical-align:top;border:1px solid #d9dfe5;padding:9px 12px">
    <div><span class="muted">المدة:</span> {{ $label }}</div>
    <div><span class="muted">من:</span> {{ $from->format('Y-m-d') }} <span class="muted">إلى:</span> {{ $to->format('Y-m-d') }}</div>
    <div><span class="muted">عدد الحركات:</span> {{ $rows->count() }}</div>
  </td>
</tr></table>

<table style="margin-top:12px"><tr>
  <td style="width:24%;border:1px solid #d9dfe5;padding:8px 10px"><div class="muted">رصيد سابق</div><div style="font-size:12pt;font-weight:bold">{{ $f($opening) }}</div></td>
  <td style="width:1.3%"></td>
  <td style="width:24%;border:1px solid #d9dfe5;padding:8px 10px"><div class="muted">{{ $debitLabel }} خلال المدة</div><div style="font-size:12pt;font-weight:bold">{{ $f($totalDebit) }}</div></td>
  <td style="width:1.3%"></td>
  <td style="width:24%;border:1px solid #d9dfe5;padding:8px 10px"><div class="muted">{{ $creditLabel }} خلال المدة</div><div style="font-size:12pt;font-weight:bold">{{ $f($totalCredit) }}</div></td>
  <td style="width:1.3%"></td>
  <td style="background-color:#1b2a3a;padding:8px 10px"><div style="font-size:9pt;color:#cfd8e3">{{ $closingLabel }}</div><div style="font-size:13pt;font-weight:bold;color:#ffffff">{{ $f(abs($closing)) }} {{ $cur }}</div></td>
</tr></table>

<table class="led" style="margin-top:14px">
  <thead><tr>
    <th style="width:11%;text-align:right">التاريخ</th>
    <th style="text-align:right">البيان</th>
    <th style="width:11%;text-align:right">الاستحقاق</th>
    <th style="width:13%;text-align:left">{{ $debitLabel }}</th>
    <th style="width:13%;text-align:left">{{ $creditLabel }}</th>
    <th style="width:14%;text-align:left">الرصيد</th>
  </tr></thead>
  <tbody>
    <tr>
      <td colspan="5" style="background-color:#f6f8fa;font-weight:bold">رصيد سابق (قبل {{ $from->format('Y-m-d') }})</td>
      <td style="background-color:#f6f8fa;text-align:left;font-weight:bold">{{ $f($opening) }}</td>
    </tr>
  @forelse($rows as $i => $r)
    @php $bg = $i % 2 ? '' : 'background-color:#fafbfc;'; @endphp
    <tr>
      <td style="{{ $bg }}">{{ $r['date']->format('Y-m-d') }}</td>
      <td style="{{ $bg }}">{{ $r['text'] }}@if($r['sub'])<div class="muted">{{ $r['sub'] }}</div>@endif</td>
      <td style="{{ $bg }}color:#5d6b79">{{ $r['due'] ? $r['due']->format('Y-m-d') : '' }}</td>
      <td style="{{ $bg }}text-align:left">{{ $r['debit'] ? $f($r['debit']) : '' }}</td>
      <td style="{{ $bg }}text-align:left">{{ $r['credit'] ? $f($r['credit']) : '' }}</td>
      <td style="{{ $bg }}text-align:left;font-weight:bold">{{ $f($r['balance']) }}</td>
    </tr>
  @empty
    <tr><td colspan="6" style="text-align:center;color:#5d6b79;padding:14px">لا توجد حركات في هذه المدة.</td></tr>
  @endforelse
    <tr>
      <td colspan="3" style="background-color:#1b2a3a;color:#ffffff;font-weight:bold;padding:9px 8px">الإجمالي والرصيد الختامي</td>
      <td style="background-color:#1b2a3a;color:#ffffff;font-weight:bold;text-align:left;padding:9px 8px">{{ $f($totalDebit) }}</td>
      <td style="background-color:#1b2a3a;color:#ffffff;font-weight:bold;text-align:left;padding:9px 8px">{{ $f($totalCredit) }}</td>
      <td style="background-color:#1b2a3a;color:#ffffff;font-weight:bold;text-align:left;padding:9px 8px">{{ $f($closing) }}</td>
    </tr>
  </tbody>
</table>

<table style="margin-top:26px;border-top:2px solid #0b6e6e"><tr>
  <td style="padding-top:9px;vertical-align:top">
    @foreach($store['accounts'] as $a)<div style="font-weight:bold">{{ $a }}</div>@endforeach
  </td>
  <td style="padding-top:9px;vertical-align:top;text-align:left">
    <div style="font-weight:bold">{{ $store['footer'] }}</div>
    <div class="muted">{{ $store['name'] }}@if($store['phone']) — {{ $store['phone'] }}@endif</div>
  </td>
</tr></table>
</div>
@if($web)<script>window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 500); });</script>@endif
</body></html>
