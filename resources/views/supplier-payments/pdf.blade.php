<!doctype html>
<html dir="rtl" lang="ar"><head><meta charset="utf-8">
<style>
body{font-family:dejavusans;font-size:11pt;color:#1b2a3a;direction:rtl;text-align:right}
table{border-collapse:collapse;width:100%}
.muted{color:#5d6b79;font-size:9pt}
.row td{padding:9px 6px;border-bottom:1px solid #d9dfe5;vertical-align:top}
</style></head>
<body>
@if($payment->isVoided())<div style="color:#b3261e;border:2px solid #b3261e;text-align:center;font-size:16pt;font-weight:bold;padding:6px;margin-bottom:10px">ملغاة@if($payment->void_reason) — {{ $payment->void_reason }}@endif</div>@endif
@php $cur = \App\Models\Setting::currency(); @endphp
<table style="border-bottom:2px solid #1b2a3a;margin-bottom:14px"><tr>
  <td style="width:50%;padding-bottom:10px"><div class="muted">سند صرف</div><div style="font-size:22pt;font-weight:bold">#{{ $payment->id }}</div></td>
  <td style="width:50%;padding-bottom:10px;text-align:left"><div class="muted">التاريخ</div><div>{{ $payment->paid_at->format('Y-m-d') }}</div></td>
</tr></table>

<table>
  <tr class="row"><td class="muted" style="width:28%">المورد</td><td style="font-size:13pt;font-weight:bold">{{ $party->name }}@if($party->phone)<div dir="ltr" class="muted" style="text-align:right">{{ $party->phone }}</div>@endif</td></tr>
  <tr class="row"><td class="muted">طريقة الدفع</td><td>{{ $payment->method }}</td></tr>
  <tr class="row"><td class="muted">سجّله</td><td>{{ $payment->user?->name ?? '—' }}</td></tr>
  @if($payment->note)<tr class="row"><td class="muted">ملاحظة</td><td>{{ $payment->note }}</td></tr>@endif
</table>

<table style="margin-top:16px;background-color:#eef1f4"><tr>
  <td style="padding:14px 12px;width:28%" class="muted">المبلغ</td>
  <td style="padding:14px 12px;font-size:18pt;font-weight:bold">{{ number_format($payment->amount, 2) }} {{ $cur }}</td>
</tr></table>

<table style="margin-top:16px"><tr>
  <td style="padding:8px 6px;border-top:1px solid #d9dfe5"><span class="muted">المتبقي للمورد بعد هذه الدفعة:</span> <b>{{ number_format($balanceAfter, 2) }} {{ $cur }}</b></td>
</tr></table>

<table style="margin-top:46px"><tr>
  <td style="width:45%;border-top:1px solid #5d6b79;padding-top:6px;text-align:center" class="muted">المُسلِّم</td>
  <td style="width:10%"></td>
  <td style="width:45%;border-top:1px solid #5d6b79;padding-top:6px;text-align:center" class="muted">المورد</td>
</tr></table>
</body></html>
