@extends('layouts.app')
@section('title', 'فاتورة #'.$sale->id)
@section('content')
<style>
@media print{.side,.topbar,.scrim,.noprint,.alert{display:none!important}main{margin:0;padding:0;max-width:none}body{background:#fff}.panel{border:0;padding:0}}
.inv-head{border-bottom:2px solid var(--ink);padding-bottom:1rem;margin-bottom:1rem}
</style>
@php
  $cur = \App\Models\Setting::currency();
  $late = $sale->due_date->isPast();
  $fmt = fn ($v) => rtrim(rtrim(number_format($v, 2), '0'), '.');
@endphp
@include('partials.doc-actions', ['doc' => $sale, 'editRoute' => route('sales.edit', $sale), 'voidRoute' => route('sales.void', $sale), 'module' => 'sales', 'what' => 'الفاتورة', 'confirm' => 'إلغاء هذه الفاتورة؟ سيُعكس أثرها على المخزون وحساب العميل والصندوق.'])
@include('partials.print-bar', ['type' => 'sales', 'id' => $sale->id, 'name' => 'invoice'])
<div class="d-flex flex-wrap gap-2 mb-3 noprint">
  @if($customer)
  <a href="{{ route('customers.show', $customer) }}" class="btn btn-outline-dark">كشف حساب العميل</a>
  <a href="{{ route('sales.create', ['customer' => $customer->id]) }}" class="btn btn-outline-secondary">فاتورة جديدة لنفس العميل</a>
  @endif
</div>

<div class="panel" id="invoice">
  <div class="inv-head d-flex flex-wrap justify-content-between gap-3">
    <div>
      <div class="muted">{{ $sale->payment_type === 'cash' ? 'فاتورة بيع نقدي' : 'فاتورة بيع آجل' }}</div>
      <div class="h3 mb-0 num">#{{ $sale->id }}</div>
    </div>
    <div class="text-md-start">
      @if($customer)
      <div class="fw-medium fs-5">{{ $customer->name }}</div>
      @if($customer->phone)<div class="muted num" dir="ltr" style="text-align:right">{{ $customer->phone }}</div>@endif
      @if($customer->address)<div class="muted">{{ $customer->address }}</div>@endif
      @else
      <div class="fw-medium fs-5">{{ $sale->customer_name ?: 'بيع نقدي' }}</div>
      <div class="muted small">مسجّل في الصندوق</div>
      @endif
    </div>
  </div>

  <div class="row g-3 mb-3">
    <div class="col-6 col-md-3"><div class="muted small">تاريخ الفاتورة</div><div class="num">{{ $sale->invoice_date->format('Y-m-d') }}</div></div>
    @if($sale->payment_type !== 'cash')
    <div class="col-6 col-md-3"><div class="muted small">تاريخ الاستحقاق</div><div class="num {{ $late ? 'warn' : '' }}">{{ $sale->due_date->format('Y-m-d') }}</div></div>
    @endif
    <div class="col-6 col-md-3"><div class="muted small">البائع</div><div>{{ $sale->user?->name ?? '—' }}</div></div>
    <div class="col-6 col-md-3"><div class="muted small">طريقة الدفع</div><div>@if($sale->payment_type === 'cash')<span class="badge text-bg-success">نقدي (الصندوق)</span>@else<span class="badge text-bg-secondary">آجل</span>@endif</div></div>
  </div>

  <div class="table-responsive">
  <table class="table align-middle items">
    <thead><tr><th style="width:50px">#</th><th>الصنف</th><th>الباركود</th><th>الكمية</th><th>السعر</th><th>الإجمالي</th></tr></thead>
    <tbody>
      @foreach($sale->items as $i => $it)
      <tr><td class="muted">{{ $i + 1 }}</td><td>{{ $it->name }}</td><td class="num muted">{{ $it->barcode ?: $it->product?->barcode }}</td><td class="num">{{ $fmt($it->qty) }} <small class="muted">{{ $it->unit ?: 'حبة' }}</small></td><td class="num">{{ number_format($it->price, 2) }}</td><td class="num">{{ number_format($it->line_total, 2) }}</td></tr>
      @endforeach
    </tbody>
    <tfoot>
      @if($sale->discount > 0)<tr><td colspan="5">إجمالي البنود</td><td class="num">{{ number_format($sale->total + $sale->discount, 2) }} {{ $cur }}</td></tr><tr><td colspan="5">الخصم</td><td class="num">-{{ number_format($sale->discount, 2) }} {{ $cur }}</td></tr>@endif
      <tr class="fw-medium fs-5"><td colspan="5">الإجمالي بعد الخصم</td><td class="num">{{ number_format($sale->total, 2) }} {{ $cur }}</td></tr>
    </tfoot>
  </table>
  </div>

  @if($sale->notes)<p class="mb-3"><span class="muted">ملاحظات:</span> {{ $sale->notes }}</p>@endif

  @if($customer)
  <div class="border-top pt-3 d-flex flex-wrap gap-4">
    <div><div class="muted small">رصيد العميل الحالي</div><div class="h5 mb-0 num {{ $customer->balance > 0 ? 'bad' : 'okc' }}">{{ number_format($customer->balance, 2) }} {{ $cur }}</div></div>
    @if($customer->credit_limit > 0)
    <div><div class="muted small">سقف العميل</div><div class="h5 mb-0 num">{{ number_format($customer->credit_limit, 2) }} {{ $cur }}</div></div>
    @endif
  </div>
  @endif
</div>

@endsection
