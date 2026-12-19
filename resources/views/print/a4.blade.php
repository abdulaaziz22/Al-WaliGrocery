@php
  $cur = \App\Models\Setting::currency();
  $f = fn ($v) => number_format($v, 2);
  $fq = fn ($v) => rtrim(rtrim(number_format($v, 2), '0'), '.');
  $p = $d['party']; $hasItems = ! empty($d['items']);
@endphp
<!doctype html>
<html dir="rtl" lang="ar"><head><meta charset="utf-8">
<title>{{ $d['title'] }} #{{ $d['no'] }}</title>
@if($web)<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;600;700&display=swap" rel="stylesheet">@endif
<style>
body{font-family:{{ $web ? "'IBM Plex Sans Arabic', Arial, Tahoma, sans-serif" : 'xbriyaz' }};font-size:10.5pt;color:#111;direction:rtl;text-align:right;background:#fff}
table{border-collapse:collapse;width:100%}
.muted{color:#607080;font-size:9pt}
.sheet{border-top:5px solid #bf7b20}
.items{border:1px solid #d9dfe5;border-radius:4px;overflow:hidden}
.items th{background-color:#173c35;color:#ffffff;padding:10px 9px;font-size:9.5pt;border:0}
.items td{padding:9px 9px;border-bottom:1px solid #e3e8ed;vertical-align:top}
.items tbody tr:nth-child(even){background-color:#f7f9fa}
.meta-card{border:1px solid #d9dfe5;border-radius:5px;background-color:#fbfcfd}
.summary-card{border:1px solid #d9dfe5;border-radius:5px;background-color:#fbfcfd}
.summary-total{background-color:#173c35;color:#ffffff;border-radius:5px}
.footer-line{border-top:2px solid #bf7b20}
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
@if($d['void'])<div style="border:2px solid #111;color:#111;text-align:center;font-size:15pt;font-weight:bold;padding:5px;margin-bottom:10px">مستند ملغى@if(! empty($d['void']['reason'])) — {{ $d['void']['reason'] }}@endif</div>@endif

<table style="background-color:#173c35;border-radius:5px;overflow:hidden"><tr>
  <td style="padding:16px 18px;width:62%;vertical-align:top">
    <img src="{{ $web ? asset('images/alwali-logo.png') : public_path('images/alwali-logo.png') }}" alt="{{ $store['name'] }}" style="width:145px;height:auto;border-radius:8px;margin-bottom:6px">
    <div style="font-size:23pt;font-weight:bold;color:#ffffff">{{ $store['name'] }}</div>
    @if($store['location'])<div style="font-size:10pt;color:#dddddd">{{ $store['location'] }}</div>@endif
    @if($store['phone'])<div style="font-size:10pt;color:#dddddd">هاتف: {{ $store['phone'] }}</div>@endif
  </td>
  <td style="padding:16px 18px;vertical-align:top;text-align:left">
    <div style="font-size:12pt;color:#dddddd">{{ $d['title'] }}@if($d['badge']) ({{ $d['badge'] }})@endif</div>
    <div style="font-size:23pt;font-weight:bold;color:#ffffff">#{{ $d['no'] }}</div>
    <div style="font-size:10pt;color:#dddddd">{{ $d['date'] }}</div>
  </td>
</tr></table>
<table><tr><td style="background-color:#bf7b20;height:4px;font-size:1px;line-height:4px">&nbsp;</td></tr></table>

<table style="margin-top:14px"><tr>
  <td class="meta-card" style="width:50%;vertical-align:top;padding:11px 13px">
    <div class="muted">{{ $d['party_label'] }}</div>
    <div style="font-size:13pt;font-weight:bold">{{ $p['name'] }}</div>
    @if(! empty($p['phone']))<div class="muted">هاتف: {{ $p['phone'] }}</div>@endif
    @if(! empty($p['address']))<div class="muted">{{ $p['address'] }}</div>@endif
  </td>
  <td style="width:2%"></td>
  <td class="meta-card" style="vertical-align:top;padding:11px 13px">
    @foreach($d['meta'] as $m)<div><span class="muted">{{ $m['label'] }}:</span> {{ $m['value'] }}</div>@endforeach
  </td>
</tr></table>

@if($hasItems)
<table class="items" style="margin-top:14px">
  <thead><tr>
    <th style="width:6%;text-align:right">#</th>
    <th style="text-align:right">الصنف</th>
    <th style="width:11%;text-align:center">الكمية</th>
    <th style="width:16%;text-align:left">السعر</th>
    <th style="width:18%;text-align:left">الإجمالي</th>
  </tr></thead>
  <tbody>
  @foreach($d['items'] as $i => $it)
    @php $bg = $i % 2 ? 'background-color:#f2f2f2;' : ''; @endphp
    <tr>
      <td style="{{ $bg }}color:#5d6b79">{{ $i + 1 }}</td>
      <td style="{{ $bg }}">{{ $it['name'] }}@if(! empty($it['barcode']))<div class="muted">{{ $it['barcode'] }}</div>@endif</td>
      <td style="{{ $bg }}text-align:center">{{ $fq($it['qty']) }} {{ $it['unit'] ?? '' }}</td>
      <td style="{{ $bg }}text-align:left">{{ $f($it['price']) }}</td>
      <td style="{{ $bg }}text-align:left">{{ $f($it['amount']) }}</td>
    </tr>
  @endforeach
  </tbody>
</table>
@else
<table style="margin-top:14px;background-color:#f2f2f2"><tr>
  <td style="padding:16px 18px;width:30%" class="muted">{{ $d['amount_label'] }}</td>
  <td style="padding:16px 18px;font-size:22pt;font-weight:bold">{{ $f($d['total']) }} {{ $cur }}</td>
</tr></table>
@endif

<table style="margin-top:14px"><tr>
  <td style="width:55%;vertical-align:top;padding-left:14px">
    @if($d['notes'])<div class="muted">ملاحظات</div><div>{{ $d['notes'] }}</div>@endif
  </td>
  <td style="width:45%;vertical-align:top">
    <table class="summary-card" style="padding:4px">
      @if($hasItems && !empty($d['subtotal']) && $d['subtotal'] != $d['total'])
      <tr><td style="padding:8px 13px" class="muted">إجمالي البنود</td><td style="padding:8px 13px;text-align:left">{{ $f($d['subtotal']) }} {{ $cur }}</td></tr>
      @endif
      @if($hasItems)
      <tr>
        <td class="summary-total" style="padding:12px 13px;font-size:12pt;font-weight:bold">{{ $d['amount_label'] }}</td>
        <td class="summary-total" style="padding:12px 13px;font-size:14pt;font-weight:bold;text-align:left">{{ $f($d['total']) }} {{ $cur }}</td>
      </tr>
      @endif
      @foreach($d['extras'] as $x)
      <tr>
        <td style="padding:8px 13px;border-bottom:1px solid #d9dfe5" class="muted">{{ $x['label'] }}</td>
        <td style="padding:8px 13px;border-bottom:1px solid #d9dfe5;text-align:left;font-weight:bold">{{ $x['value'] }}</td>
      </tr>
      @endforeach
    </table>
  </td>
</tr></table>

<table style="margin-top:34px"><tr>
  <td style="width:40%;border-top:1px solid #5d6b79;padding-top:6px;text-align:center" class="muted">{{ $d['sign'][0] }}</td>
  <td style="width:20%"></td>
  <td style="width:40%;border-top:1px solid #5d6b79;padding-top:6px;text-align:center" class="muted">{{ $d['sign'][1] }}</td>
</tr></table>

<table class="footer-line" style="margin-top:22px"><tr>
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
