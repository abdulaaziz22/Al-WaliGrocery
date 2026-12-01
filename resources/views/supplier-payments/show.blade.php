@extends('layouts.app')
@section('title', 'سند صرف #'.$payment->id)
@section('content')
<style>
@media print{.side,.topbar,.scrim,.noprint,.alert{display:none!important}main{margin:0;padding:0;max-width:none}body{background:#fff}.panel{border:0;padding:0}}
.inv-head{border-bottom:2px solid var(--ink);padding-bottom:1rem;margin-bottom:1rem}
.amount-box{background:var(--bg);border-radius:8px;padding:1rem 1.25rem}
</style>
@php $cur = config('app.currency', 'ر.س'); @endphp
@include('partials.doc-actions', ['doc' => $payment, 'editRoute' => route('supplier-payments.edit', $payment), 'voidRoute' => route('supplier-payments.void', $payment), 'module' => 'purchases', 'what' => 'السند', 'confirm' => 'إلغاء هذا السند؟ سيُعاد المبلغ إلى مستحق المورد ويُعكس قيد الصندوق.'])
<div class="d-flex flex-wrap gap-2 mb-3 noprint">
  <button onclick="window.print()" class="btn btn-main">طباعة</button>
  <button type="button" id="pdfShare" class="btn btn-outline-dark">مشاركة PDF</button>
  <a href="{{ route('supplier-payments.pdf', ['supplierPayment' => $payment->id, 'dl' => 1]) }}" class="btn btn-outline-secondary">تحميل PDF</a>
  <a href="{{ route('suppliers.show', $party) }}" class="btn btn-outline-dark">كشف الحساب</a>
  <a href="{{ route('supplier-payments.create', ['supplier' => $party->id]) }}" class="btn btn-outline-secondary">دفعة جديدة</a>
</div>
<div class="panel">
  <div class="inv-head d-flex flex-wrap justify-content-between gap-3">
    <div><div class="muted">سند صرف</div><div class="h3 mb-0 num">#{{ $payment->id }}</div></div>
    <div class="text-md-start"><div class="muted small">التاريخ</div><div class="num">{{ $payment->paid_at->format('Y-m-d') }}</div></div>
  </div>
  <div class="row g-3 mb-3">
    <div class="col-md-6"><div class="muted small">المورد</div><div class="fs-5 fw-medium">{{ $party->name }}</div>
      @if($party->phone)<div class="muted num" dir="ltr" style="text-align:right">{{ $party->phone }}</div>@endif</div>
    <div class="col-md-6"><div class="muted small">طريقة الدفع</div><div>{{ $payment->method }}</div></div>
    <div class="col-md-6"><div class="muted small">سجّله</div><div>{{ $payment->user?->name ?? '—' }}</div></div>
  </div>
  <div class="amount-box">
    <div class="muted small">المبلغ</div>
    <div class="display-6 num fw-semibold">{{ number_format($payment->amount, 2) }} <small class="fs-6 muted">{{ $cur }}</small></div>
  </div>
  @if($payment->note)<p class="mt-3 mb-0"><span class="muted">ملاحظة:</span> {{ $payment->note }}</p>@endif
  <div class="border-top pt-3 mt-3"><span class="muted">المتبقي للمورد بعد هذه الدفعة:</span> <b class="num">{{ number_format($balanceAfter, 2) }} {{ $cur }}</b></div>
</div>

<script>
(() => {
  const url = "{{ route('supplier-payments.pdf', ['supplierPayment' => $payment->id]) }}", name = 'voucher-{{ $payment->id }}.pdf', btn = document.getElementById('pdfShare');
  // نجهّز الملف مسبقاً ليكون زر المشاركة فورياً (بعض الجوالات تشترط أن تأتي المشاركة مباشرة بعد اللمس)
  let pending = null;
  const getBlob = () => pending || (pending = fetch(url, { credentials: 'same-origin' })
    .then(r => { if (!r.ok) throw new Error(r.status); return r.blob(); }).catch(e => { pending = null; throw e; }));
  window.addEventListener('load', () => getBlob().catch(() => {}));
  btn.onclick = async () => {
    const t = btn.textContent; btn.disabled = true; btn.textContent = 'جارٍ التجهيز…';
    try {
      const blob = await getBlob(), file = new File([blob], name, { type: 'application/pdf' });
      if (navigator.canShare && navigator.canShare({ files: [file] })) {
        try { await navigator.share({ files: [file], title: name }); }
        catch (e) { if (e.name === 'NotAllowedError') location.href = url + '?dl=1'; else throw e; }
      } else location.href = url + '?dl=1';
    } catch (e) { if (e.name !== 'AbortError') alert('تعذّر إنشاء ملف PDF. جرّب زر تحميل PDF.'); }
    finally { btn.disabled = false; btn.textContent = t; }
  };
})();
</script>
@endsection
