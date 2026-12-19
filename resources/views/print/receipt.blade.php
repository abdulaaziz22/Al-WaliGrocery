@php
  $cur = \App\Models\Setting::currency();
  $f = fn ($v) => number_format($v, 2);
  $fq = fn ($v) => rtrim(rtrim(number_format($v, 2), '0'), '.');
  $p = $d['party']; $fs = $w >= 80 ? 9 : 8;
@endphp
<!doctype html>
<html dir="rtl" lang="ar"><head><meta charset="utf-8">
<title>{{ $d['title'] }} #{{ $d['no'] }}</title>
@if($web)<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;600;700&display=swap" rel="stylesheet">@endif
<style>
body{font-family:{{ $web ? "'IBM Plex Sans Arabic', Arial, Tahoma, sans-serif" : 'xbriyaz' }};font-size:{{ $fs }}pt;color:#000000;direction:rtl;text-align:right}
table{border-collapse:collapse;width:100%}
.c{text-align:center}
.dash{border-top:1px dashed #000000;margin:5px 0}
@if($web)
*{-webkit-print-color-adjust:exact;print-color-adjust:exact}
@@page{size:{{ $w }}mm auto;margin:2mm}
body{width:{{ $w - 6 }}mm;margin:0 auto}
@@media screen{html{background:#e9edf1} body{background:#fff;padding:3mm;margin:10px auto;box-shadow:0 2px 12px rgba(0,0,0,.2)}}
@@media print{.noprint{display:none}}
@endif
</style></head>
<body>
@if($web)<div class="noprint c" style="margin-bottom:8px"><button onclick="window.print()" style="padding:6px 18px;font-size:13px;cursor:pointer">طباعة</button></div>@endif
@if($d['void'])<div class="c" style="border:2px solid #000000;font-weight:bold;padding:3px;margin-bottom:5px">مستند ملغى</div>@endif

<div class="c">
  <img src="{{ $web ? asset('images/alwali-logo.png') : public_path('images/alwali-logo.png') }}" alt="{{ $store['name'] }}" style="width:{{ $w >= 80 ? 48 : 42 }}mm;height:auto;border-radius:5px;margin-bottom:2px">
  <div style="font-size:{{ $fs + 6 }}pt;font-weight:bold">{{ $store['name'] }}</div>
  @if($store['location'])<div>{{ $store['location'] }}</div>@endif
  @if($store['phone'])<div>هاتف: {{ $store['phone'] }}</div>@endif
</div>
<div class="dash" style="border-color:#bf7b20"></div>
<div class="c" style="font-size:{{ $fs + 2 }}pt;font-weight:bold">{{ $d['title'] }}@if($d['badge']) ({{ $d['badge'] }})@endif</div>
<table>
  <tr><td>رقم: <b>#{{ $d['no'] }}</b></td><td style="text-align:left">{{ $d['date'] }}</td></tr>
  <tr><td colspan="2">{{ $d['party_label'] }}: <b>{{ $p['name'] }}</b></td></tr>
  @foreach($d['meta'] as $m)<tr><td colspan="2">{{ $m['label'] }}: {{ $m['value'] }}</td></tr>@endforeach
</table>
<div class="dash" style="border-color:#bf7b20"></div>

@if(! empty($d['items']))
<table>
  @foreach($d['items'] as $it)
  <tr><td colspan="2" style="font-weight:bold;padding-top:3px">{{ $it['name'] }}</td></tr>
  <tr><td>{{ $fq($it['qty']) }} {{ $it['unit'] ?? '' }} × {{ $f($it['price']) }}</td><td style="text-align:left">{{ $f($it['amount']) }}</td></tr>
  @endforeach
</table>
<div class="dash"></div>
@endif

<table>
  <tr>
    <td style="font-size:{{ $fs + 2 }}pt;font-weight:bold">{{ $d['amount_label'] }}</td>
    <td style="text-align:left;font-size:{{ $fs + 4 }}pt;font-weight:bold">{{ $f($d['total']) }} {{ $cur }}</td>
  </tr>
  @foreach($d['extras'] as $x)
  <tr><td style="padding-top:3px">{{ $x['label'] }}</td><td style="text-align:left;padding-top:3px">{{ $x['value'] }}</td></tr>
  @endforeach
</table>
@if($d['notes'])<div style="margin-top:4px">ملاحظات: {{ $d['notes'] }}</div>@endif
<div class="dash"></div>

@if(empty($d['items']))
<table style="margin:10px 0 4px">
  <tr><td style="border-top:1px solid #000000;padding-top:3px;width:45%" class="c">{{ $d['sign'][0] }}</td><td style="width:10%"></td><td style="border-top:1px solid #000000;padding-top:3px;width:45%" class="c">{{ $d['sign'][1] }}</td></tr>
</table>
@endif
<div class="c">
  @foreach($store['accounts'] as $a)<div style="font-weight:bold">{{ $a }}</div>@endforeach
  <div style="margin-top:3px;font-weight:bold">{{ $store['footer'] }}</div>
</div>
@if($web)<script>window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 500); });</script>@endif
</body></html>
