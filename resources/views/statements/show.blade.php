@extends('layouts.app')
@section('title', 'كشف حساب '.$party->name)
@section('content')
@php
  $cur = \App\Models\Setting::currency(); $f = fn ($v) => number_format($v, 2);
  $debitLabel = $isCustomer ? 'عليه' : 'مشتريات'; $creditLabel = $isCustomer ? 'له' : 'مدفوع';
  $q = ['type' => $type, 'id' => $party->id];
  $back = $isCustomer ? route('customers.show', $party) : route('suppliers.show', $party);
@endphp
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h4 mb-0">كشف حساب: {{ $party->name }}</h1>
    <div class="muted">{{ $label }}</div>
  </div>
  <a href="{{ $back }}" class="btn btn-outline-secondary">رجوع</a>
</div>

<form method="get" class="panel mb-3">
  <div class="row g-2 align-items-end">
    <div class="col-md-3"><label class="form-label">الشهر</label><input type="month" name="month" value="{{ $month }}" class="form-control"></div>
    <div class="col-6 col-md-2"><label class="form-label">أو من</label><input type="date" name="from" value="{{ $month || $all ? '' : $from->toDateString() }}" class="form-control"></div>
    <div class="col-6 col-md-2"><label class="form-label">إلى</label><input type="date" name="to" value="{{ $month || $all ? '' : $to->toDateString() }}" class="form-control"></div>
    <div class="col-md-2"><button class="btn btn-main w-100">عرض الكشف</button></div>
  </div>
  <div class="d-flex flex-wrap gap-2 mt-3 align-items-center">
    <span class="muted small">مدة سريعة:</span>
    <a href="{{ route('statements.show', $q + ['month' => now()->format('Y-m')]) }}" class="btn btn-sm btn-outline-dark">هذا الشهر</a>
    <a href="{{ route('statements.show', $q + ['month' => now()->subMonthNoOverflow()->format('Y-m')]) }}" class="btn btn-sm btn-outline-dark">الشهر الماضي</a>
    <a href="{{ route('statements.show', $q + ['all' => 1]) }}" class="btn btn-sm btn-outline-dark">كل الفترة</a>
  </div>
</form>

<div class="row g-3 mb-3">
  <div class="col-6 col-md-3"><div class="panel"><div class="muted small">رصيد سابق</div><div class="h5 mb-0 num">{{ $f($opening) }}</div></div></div>
  <div class="col-6 col-md-3"><div class="panel"><div class="muted small">{{ $debitLabel }} خلال المدة</div><div class="h5 mb-0 num">{{ $f($totalDebit) }}</div></div></div>
  <div class="col-6 col-md-3"><div class="panel"><div class="muted small">{{ $creditLabel }} خلال المدة</div><div class="h5 mb-0 num okc">{{ $f($totalCredit) }}</div></div></div>
  <div class="col-6 col-md-3"><div class="panel"><div class="muted small">الرصيد الختامي</div><div class="h5 mb-0 num {{ $closing > 0 ? 'bad' : 'okc' }}">{{ $f($closing) }} <small class="muted">{{ $cur }}</small></div></div></div>
</div>

<div class="d-flex flex-wrap gap-2 mb-3 noprint">
  <button type="button" class="btn btn-main" id="stPrint">طباعة الكشف</button>
  <button type="button" class="btn btn-outline-dark" id="stShare">مشاركة PDF</button>
  <a href="#" class="btn btn-outline-secondary" id="stDl">تحميل PDF</a>
</div>

<div class="panel p-0 table-responsive">
<table class="table align-middle mb-0">
  <thead><tr><th>التاريخ</th><th>البيان</th><th>الاستحقاق</th><th>{{ $debitLabel }}</th><th>{{ $creditLabel }}</th><th>الرصيد</th></tr></thead>
  <tbody>
    <tr class="table-light">
      <td colspan="5" class="fw-medium">رصيد سابق (قبل {{ $from->format('Y-m-d') }})</td>
      <td class="num fw-medium">{{ $f($opening) }}</td>
    </tr>
  @forelse($rows as $r)
    @php
      $href = match ($r['kind']) {
        'sale' => route('sales.show', $r['id']), 'purchase' => route('purchases.show', $r['id']),
        'payment' => $isCustomer ? route('payments.show', $r['id']) : route('supplier-payments.show', $r['id']),
      };
    @endphp
    <tr>
      <td class="num">{{ $r['date']->format('Y-m-d') }}</td>
      <td><a href="{{ $href }}" class="text-decoration-none">{{ $r['text'] }}</a>
        @if($r['sub'])<div class="muted small">{{ $r['sub'] }}</div>@endif</td>
      <td class="num muted">{{ $r['due'] ? $r['due']->format('Y-m-d') : '' }}</td>
      <td class="num">{{ $r['debit'] ? $f($r['debit']) : '' }}</td>
      <td class="num okc">{{ $r['credit'] ? $f($r['credit']) : '' }}</td>
      <td class="num fw-medium">{{ $f($r['balance']) }}</td>
    </tr>
  @empty
    <tr><td colspan="6" class="text-center muted py-4">لا توجد حركات في هذه المدة.</td></tr>
  @endforelse
  </tbody>
  <tfoot>
    <tr class="fw-medium">
      <td colspan="3">الإجمالي والرصيد الختامي</td>
      <td class="num">{{ $f($totalDebit) }}</td>
      <td class="num okc">{{ $f($totalCredit) }}</td>
      <td class="num {{ $closing > 0 ? 'bad' : '' }}">{{ $f($closing) }}</td>
    </tr>
  </tfoot>
</table>
</div>

<script>
(() => {
  const base = "{{ route('statements.show', ['type' => $type, 'id' => $party->id]) }}", name = 'statement-{{ $party->id }}.pdf';
  const url = (mode, dl) => { const p = new URLSearchParams(location.search); p.set('mode', mode); if (dl) p.set('dl', '1'); return base + '?' + p.toString(); };
  document.getElementById('stPrint').onclick = () => window.open(url('print'), '_blank');
  document.getElementById('stDl').onclick = e => { e.preventDefault(); location.href = url('pdf', true); };
  // نجهّز الملف مسبقاً ليكون زر المشاركة فورياً
  let pending = null;
  const getBlob = () => pending || (pending = fetch(url('pdf'), { credentials: 'same-origin' })
    .then(r => { if (!r.ok) throw new Error(r.status); return r.blob(); }).catch(e => { pending = null; throw e; }));
  window.addEventListener('load', () => getBlob().catch(() => {}));
  const btn = document.getElementById('stShare');
  btn.onclick = async () => {
    const t = btn.textContent; btn.disabled = true; btn.textContent = 'جارٍ التجهيز…';
    try {
      const blob = await getBlob(), file = new File([blob], name, { type: 'application/pdf' });
      if (navigator.canShare && navigator.canShare({ files: [file] })) {
        try { await navigator.share({ files: [file], title: name }); }
        catch (e) { if (e.name === 'NotAllowedError') location.href = url('pdf', true); else throw e; }
      } else location.href = url('pdf', true);
    } catch (e) { if (e.name !== 'AbortError') alert('تعذّر إنشاء ملف PDF. جرّب زر تحميل PDF.'); }
    finally { btn.disabled = false; btn.textContent = t; }
  };
})();
</script>
@endsection
