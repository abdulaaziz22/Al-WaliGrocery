@extends('layouts.app')
@section('title', 'فاتورة شراء #'.$purchase->id)
@section('content')
<style>
@media print{.side,.topbar,.scrim,.noprint,.alert{display:none!important}main{margin:0;padding:0;max-width:none}body{background:#fff}.panel{border:0;padding:0}}
.inv-head{border-bottom:2px solid var(--ink);padding-bottom:1rem;margin-bottom:1rem}
</style>
@php
  $cur = config('app.currency', 'ر.س');
  $late = $purchase->due_date->isPast();
  $fmt = fn ($v) => rtrim(rtrim(number_format($v, 2), '0'), '.');
@endphp
@include('partials.doc-actions', ['doc' => $purchase, 'editRoute' => route('purchases.edit', $purchase), 'voidRoute' => route('purchases.void', $purchase), 'module' => 'purchases', 'what' => 'الفاتورة', 'confirm' => 'إلغاء هذه الفاتورة؟ سيُعكس أثرها على المخزون وحساب المورد والصندوق.'])
<div class="d-flex flex-wrap gap-2 mb-3 noprint">
  <button onclick="window.print()" class="btn btn-main">طباعة</button>
  <button type="button" id="pdfShare" class="btn btn-outline-dark">مشاركة PDF</button>
  <a href="{{ route('purchases.pdf', ['purchase' => $purchase->id, 'dl' => 1]) }}" class="btn btn-outline-secondary">تحميل PDF</a>
  @if($supplier)
  <a href="{{ route('suppliers.show', $supplier) }}" class="btn btn-outline-dark">كشف حساب المورد</a>
  <a href="{{ route('purchases.create', ['supplier' => $supplier->id]) }}" class="btn btn-outline-secondary">فاتورة شراء جديدة لنفس المورد</a>
  @endif
</div>

<div class="panel" id="invoice">
  <div class="inv-head d-flex flex-wrap justify-content-between gap-3">
    <div>
      <div class="muted">{{ $purchase->payment_type === 'cash' ? 'فاتورة شراء نقدي' : 'فاتورة شراء' }}</div>
      <div class="h3 mb-0 num">#{{ $purchase->id }}</div>
    </div>
    <div class="text-md-start">
      @if($supplier)
      <div class="fw-medium fs-5">{{ $supplier->name }}</div>
      @if($supplier->phone)<div class="muted num" dir="ltr" style="text-align:right">{{ $supplier->phone }}</div>@endif
      @if($supplier->address)<div class="muted">{{ $supplier->address }}</div>@endif
      @else
      <div class="fw-medium fs-5">{{ $purchase->supplier_name ?: 'شراء نقدي' }}</div>
      <div class="muted small">مسجّل في الصندوق</div>
      @endif
    </div>
  </div>

  <div class="row g-3 mb-3">
    <div class="col-6 col-md-3"><div class="muted small">تاريخ الفاتورة</div><div class="num">{{ $purchase->invoice_date->format('Y-m-d') }}</div></div>
    @if($purchase->ref_no)<div class="col-6 col-md-3"><div class="muted small">رقم فاتورة المورد</div><div class="num">{{ $purchase->ref_no }}</div></div>@endif
    @if($purchase->payment_type !== 'cash')
    <div class="col-6 col-md-3"><div class="muted small">تاريخ الاستحقاق</div><div class="num {{ $late ? 'warn' : '' }}">{{ $purchase->due_date->format('Y-m-d') }}</div></div>
    @endif
    <div class="col-6 col-md-3"><div class="muted small">المسجِّل</div><div>{{ $purchase->user?->name ?? '—' }}</div></div>
    <div class="col-6 col-md-3"><div class="muted small">طريقة الدفع</div><div>@if($purchase->payment_type === 'cash')<span class="badge text-bg-success">نقدي (الصندوق)</span>@else<span class="badge text-bg-secondary">آجل</span>@endif</div></div>
  </div>

  <div class="table-responsive">
  <table class="table align-middle items">
    <thead><tr><th style="width:50px">#</th><th>الصنف</th><th>الباركود</th><th>الكمية</th><th>سعر الشراء</th><th>الإجمالي</th></tr></thead>
    <tbody>
      @foreach($purchase->items as $i => $it)
      <tr><td class="muted">{{ $i + 1 }}</td><td>{{ $it->name }}</td><td class="num muted">{{ $it->barcode ?: $it->product?->barcode }}</td><td class="num">{{ $fmt($it->qty) }}</td><td class="num">{{ number_format($it->cost, 2) }}</td><td class="num">{{ number_format($it->line_total, 2) }}</td></tr>
      @endforeach
    </tbody>
    <tfoot><tr class="fw-medium fs-5"><td colspan="5">إجمالي الفاتورة</td><td class="num">{{ number_format($purchase->total, 2) }} {{ $cur }}</td></tr></tfoot>
  </table>
  </div>

  @if($purchase->notes)<p class="mb-3"><span class="muted">ملاحظات:</span> {{ $purchase->notes }}</p>@endif

  @if($supplier)
  <div class="border-top pt-3 d-flex flex-wrap gap-4">
    <div><div class="muted small">المستحق للمورد حالياً</div><div class="h5 mb-0 num {{ $supplier->balance > 0 ? 'bad' : 'okc' }}">{{ number_format($supplier->balance, 2) }} {{ $cur }}</div></div>
    @if($supplier->credit_limit > 0)
    <div><div class="muted small">سقف المورد</div><div class="h5 mb-0 num">{{ number_format($supplier->credit_limit, 2) }} {{ $cur }}</div></div>
    @endif
  </div>
  @endif
</div>

<script>
(() => {
  const url = "{{ route('purchases.pdf', $purchase) }}", name = 'purchase-{{ $purchase->id }}.pdf', btn = document.getElementById('pdfShare');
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
