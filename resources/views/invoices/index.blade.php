@extends('layouts.app')
@section('title', 'قائمة الفواتير')
@section('content')
@php
  $sales = in_array($kind, ['sales', 'quotes']); $quotes = $kind === 'quotes'; $cur = \App\Models\Setting::currency(); $f = fn ($v) => number_format($v, 2);
  $party = $sales ? 'customer' : 'supplier';
  $period = request('period');
  $link = fn (array $q) => request()->fullUrlWithQuery($q + ['page' => null]);
@endphp
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h1 class="h4 mb-0">قائمة الفواتير</h1>
  <a href="{{ $quotes ? route('quotes.create') : ($sales ? route('sales.create') : route('purchases.create')) }}" class="btn btn-main">{{ $quotes ? 'عرض سعر جديد' : ($sales ? 'فاتورة بيع جديدة' : 'فاتورة شراء جديدة') }}</a>
</div>

<div class="btn-group mb-3" role="group">
  <a href="{{ route('invoices.index', ['kind' => 'sales']) }}" class="btn {{ $sales ? 'btn-dark' : 'btn-outline-dark' }}">فواتير البيع</a>
  <a href="{{ route('invoices.index', ['kind' => 'purchases']) }}" class="btn {{ ! $sales ? 'btn-dark' : 'btn-outline-dark' }}">فواتير الشراء</a>
  <a href="{{ route('invoices.index', ['kind' => 'quotes']) }}" class="btn {{ $quotes ? 'btn-dark' : 'btn-outline-dark' }}">عروض الأسعار</a>
</div>

<form class="panel mb-3" method="get">
  <input type="hidden" name="kind" value="{{ $kind }}">
  <div class="row g-2 align-items-end">
    <div class="col-md-4"><label class="form-label">بحث (رقم الفاتورة أو الاسم{{ $sales ? '' : ' أو رقم فاتورة المورد' }})</label>
      <input name="q" value="{{ request('q') }}" class="form-control" placeholder="مثال: 125 أو أحمد"></div>
    <div class="col-6 col-md-2"><label class="form-label">من</label><input type="date" name="from" value="{{ $period ? '' : $from }}" class="form-control"></div>
    <div class="col-6 col-md-2"><label class="form-label">إلى</label><input type="date" name="to" value="{{ $period ? '' : $to }}" class="form-control"></div>
    <div class="col-6 col-md-2"><label class="form-label">النوع</label>
      <select name="type" class="form-select"><option value="">الكل</option>
        <option value="credit" @selected(request('type') === 'credit')>آجل</option><option value="cash" @selected(request('type') === 'cash')>نقدي</option></select></div>
    <div class="col-6 col-md-2"><label class="form-label">الحالة</label>
      <select name="status" class="form-select">
        <option value="active" @selected($status === 'active')>سارية</option><option value="voided" @selected($status === 'voided')>ملغاة</option><option value="all" @selected($status === 'all')>الكل</option></select></div>
  </div>
  <div class="d-flex flex-wrap gap-2 mt-3 align-items-center">
    <button class="btn btn-main">بحث</button>
    <span class="muted small ms-2">فترة سريعة:</span>
    <a href="{{ $link(['period' => 'today', 'from' => null, 'to' => null]) }}" class="btn btn-sm {{ $period === 'today' ? 'btn-dark' : 'btn-outline-dark' }}">اليوم</a>
    <a href="{{ $link(['period' => 'month', 'from' => null, 'to' => null]) }}" class="btn btn-sm {{ $period === 'month' ? 'btn-dark' : 'btn-outline-dark' }}">هذا الشهر</a>
    <a href="{{ $link(['period' => 'last_month', 'from' => null, 'to' => null]) }}" class="btn btn-sm {{ $period === 'last_month' ? 'btn-dark' : 'btn-outline-dark' }}">الشهر الماضي</a>
    <a href="{{ route('invoices.index', ['kind' => $kind]) }}" class="btn btn-sm btn-outline-secondary">مسح التصفية</a>
  </div>
</form>

<div class="row g-3 mb-3">
  <div class="col-6 col-md-3"><div class="panel"><div class="muted small">عدد الفواتير السارية</div><div class="h5 mb-0 num">{{ $count }}</div></div></div>
  <div class="col-6 col-md-3"><div class="panel"><div class="muted small">الإجمالي</div><div class="h5 mb-0 num">{{ $f($total) }} <small class="muted">{{ $cur }}</small></div></div></div>
  <div class="col-6 col-md-3"><div class="panel"><div class="muted small">نقدي</div><div class="h5 mb-0 num">{{ $f($cash) }}</div></div></div>
  <div class="col-6 col-md-3"><div class="panel"><div class="muted small">آجل</div><div class="h5 mb-0 num">{{ $f($credit) }}</div></div></div>
</div>

<div class="panel p-0 table-responsive">
<table class="table align-middle mb-0">
  <thead><tr><th>رقم الفاتورة</th><th>التاريخ</th><th>{{ $sales ? 'العميل' : 'المورد' }}</th><th>النوع</th><th>الاستحقاق</th><th>المبلغ</th><th>{{ $sales ? 'البائع' : 'المسجِّل' }}</th><th>الحالة</th></tr></thead>
  <tbody>
  @forelse($invoices as $inv)
    @php
      $name = $inv->{$party}?->name ?? $inv->{$party.'_name'};
      $show = $quotes ? route('quotes.show', $inv) : ($sales ? route('sales.show', $inv) : route('purchases.show', $inv));
    @endphp
    <tr class="{{ $inv->voided_at ? 'opacity-50' : '' }}">
      <td><a href="{{ $show }}" class="text-decoration-none fw-medium num">#{{ $inv->id }}</a></td>
      <td class="num">{{ $inv->invoice_date->format('Y-m-d') }}</td>
      <td>
        @if($inv->{$party})<a href="{{ $sales ? route('customers.show', $inv->customer_id) : route('suppliers.show', $inv->supplier_id) }}" class="text-decoration-none">{{ $name }}</a>
        @else{{ $name ?: ($sales ? 'بيع نقدي' : 'شراء نقدي') }}@endif
        @if(! $sales && $inv->ref_no)<div class="muted small">فاتورة المورد: {{ $inv->ref_no }}</div>@endif
      </td>
      <td><span class="badge {{ $quotes ? 'status-neutral' : ($inv->payment_type === 'cash' ? 'status-ok' : 'status-neutral') }}">{{ $quotes ? 'عرض سعر' : ($inv->payment_type === 'cash' ? 'نقدي' : 'آجل') }}</span></td>
      <td class="num muted">{{ $quotes ? '' : ($inv->payment_type === 'credit' ? $inv->due_date->format('Y-m-d') : '') }}</td>
      <td class="num fw-medium">{{ $f($inv->total) }}</td>
      <td class="muted">{{ $inv->user?->name ?? '—' }}</td>
      <td>@if($inv->voided_at)<span class="badge status-bad">ملغاة</span>@elseif($inv->edited_at)<span class="badge status-warn">معدّلة</span>@else<span class="badge status-ok">سارية</span>@endif</td>
    </tr>
  @empty
    <tr><td colspan="8" class="text-center muted py-4">لا توجد فواتير مطابقة.</td></tr>
  @endforelse
  </tbody>
</table>
</div>
<div class="mt-3">{{ $invoices->links('pagination::bootstrap-5') }}</div>
@endsection
