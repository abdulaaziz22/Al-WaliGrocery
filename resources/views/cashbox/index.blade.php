@extends('layouts.app')
@section('title', 'الصندوق')
@section('content')
@php $types = \App\Models\CashTransaction::TYPES; $cur = \App\Models\Setting::currency(); $f = fn ($v) => number_format($v, 2); @endphp
<h1 class="h4 mb-1">الصندوق</h1>
<p class="muted small">دفتر مستقل عن حسابات العملاء والموردين: البيع والشراء النقدي، والدفعات النقدية، وما تسجّله هنا يدوياً.</p>

<div class="row g-3 mb-3">
  <div class="col-md-5"><div class="panel"><div class="muted">رصيد الصندوق الحالي</div>
    <div class="display-6 num {{ $balance < 0 ? 'bad' : '' }}"><span dir="ltr">{{ $f($balance) }}</span> <small class="fs-6 muted">{{ $cur }}</small></div></div></div>
  <div class="col-6 col-md-3"><div class="panel"><div class="muted small">داخل اليوم</div><div class="h5 mb-0 num okc">+{{ $f($todayIn) }}</div></div></div>
  <div class="col-6 col-md-4"><div class="panel"><div class="muted small">خارج اليوم</div><div class="h5 mb-0 num bad">-{{ $f($todayOut) }}</div></div></div>
</div>

<form method="post" action="{{ route('cashbox.store') }}" class="panel mb-3">
  @csrf
  <div class="row g-2 align-items-end">
    <div class="col-md-3"><label class="form-label">الحركة</label>
      <select name="type" class="form-select"><option value="deposit">إيداع / رصيد افتتاحي</option><option value="withdrawal">سحب / مصروف</option></select></div>
    <div class="col-6 col-md-2"><label class="form-label">المبلغ</label><input type="number" step="0.01" min="0.01" name="amount" class="form-control" required></div>
    <div class="col-6 col-md-2"><label class="form-label">التاريخ</label><input type="date" name="tx_date" class="form-control" value="{{ now()->toDateString() }}" required></div>
    <div class="col-md-3"><label class="form-label">ملاحظة</label><input name="note" class="form-control" placeholder="مثال: رصيد أول المدة، إيجار، كهرباء…"></div>
    <div class="col-md-2"><button class="btn btn-main w-100">تسجيل</button></div>
  </div>
</form>

<form class="panel mb-3">
  <div class="row g-2 align-items-end">
    <div class="col-md-4"><label class="form-label">نوع الحركة</label>
      <select name="type" class="form-select"><option value="">الكل</option>
        @foreach($types as $k => $t)<option value="{{ $k }}" @selected(request('type') == $k)>{{ $t['label'] }}</option>@endforeach</select></div>
    <div class="col-6 col-md-3"><label class="form-label">من</label><input type="date" name="from" value="{{ request('from') }}" class="form-control"></div>
    <div class="col-6 col-md-3"><label class="form-label">إلى</label><input type="date" name="to" value="{{ request('to') }}" class="form-control"></div>
    <div class="col-md-2"><button class="btn btn-outline-dark w-100">تصفية</button></div>
  </div>
  <div class="d-flex gap-4 mt-3 small">
    <div><span class="muted">الداخل:</span> <b class="num okc">+{{ $f($in) }}</b></div>
    <div><span class="muted">الخارج:</span> <b class="num bad">-{{ $f($out) }}</b></div>
    <div><span class="muted">الصافي:</span> <b class="num"><span dir="ltr">{{ $f($in - $out) }}</span></b></div>
  </div>
</form>

<div class="panel p-0 table-responsive">
<table class="table align-middle mb-0">
  <thead><tr><th>التاريخ</th><th>الحركة</th><th>المبلغ</th><th>الرصيد بعد</th><th>التفاصيل</th><th>ملاحظة</th></tr></thead>
  <tbody>
  @forelse($rows as $t)
    <tr class="{{ $t->voided_at ? 'opacity-50' : '' }}">
      <td class="num">{{ $t->tx_date->format('Y-m-d') }}</td>
      <td><span class="badge {{ $t->amount > 0 ? 'text-bg-success' : 'text-bg-danger' }}">{{ $types[$t->type]['label'] ?? $t->type }}</span>@if($t->voided_at) <span class="badge text-bg-secondary">ملغاة</span>@endif</td>
      <td class="num fw-medium {{ $t->amount > 0 ? 'okc' : 'bad' }}"><span dir="ltr">{{ $t->amount > 0 ? '+' : '' }}{{ $f($t->amount) }}</span></td>
      <td class="num"><span dir="ltr">{{ $f($t->balance_after) }}</span></td>
      <td>
        @if($t->sale_id)<a href="{{ route('sales.show', $t->sale_id) }}" class="text-decoration-none">فاتورة بيع #{{ $t->sale_id }}</a>
        @elseif($t->purchase_id)<a href="{{ route('purchases.show', $t->purchase_id) }}" class="text-decoration-none">فاتورة شراء #{{ $t->purchase_id }}</a>
        @elseif($t->payment_id)<a href="{{ route('payments.show', $t->payment_id) }}" class="text-decoration-none">سند قبض #{{ $t->payment_id }}</a>
        @elseif($t->supplier_payment_id)<a href="{{ route('supplier-payments.show', $t->supplier_payment_id) }}" class="text-decoration-none">سند صرف #{{ $t->supplier_payment_id }}</a>@endif
        @if($t->party_name)<div class="muted small">{{ $t->party_name }}</div>@endif
      </td>
      <td class="muted">{{ $t->note }}
        @if(in_array($t->type, ['deposit', 'withdrawal']) && ! $t->voided_at)
          <form method="post" action="{{ route('cashbox.void', $t) }}" class="d-inline" onsubmit="return confirm('إلغاء هذه الحركة؟ سيُسجَّل قيد عكسي في الصندوق.')">@csrf<button class="btn btn-sm btn-outline-danger">إلغاء</button></form>
        @endif
      </td>
    </tr>
  @empty
    <tr><td colspan="6" class="text-center muted py-4">لا توجد حركات في الصندوق بعد. ابدأ بتسجيل رصيد افتتاحي.</td></tr>
  @endforelse
  </tbody>
</table>
</div>
<div class="mt-3">{{ $rows->links('pagination::bootstrap-5') }}</div>
@endsection
